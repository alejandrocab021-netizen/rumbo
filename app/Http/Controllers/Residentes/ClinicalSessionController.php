<?php

namespace App\Http\Controllers\Residentes;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Residentes\Concerns\ResolvesClinicalStaff;
use App\Models\ClinicalSession;
use App\Models\MedicalAssessment;
use App\Models\Resident;
use App\Models\ResidentAppointment;
use App\Support\Audit;
use App\Support\Ingreso\MedicalFollowUp;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** Registro y consulta de sesiones clínicas (nota cifrada y protegida). */
class ClinicalSessionController extends Controller
{
    use ResolvesClinicalStaff;

    public function create(Request $request, Resident $resident): Response
    {
        Gate::authorize('writeClinical', $resident);

        $staff = $this->staffOptions();
        $userId = $request->user()->id;
        $canMedical = Gate::allows('writeMedical', $resident);

        // Las consultas y valoraciones médicas solo las registra el médico asignado.
        $types = $canMedical
            ? ClinicalSession::TYPES
            : array_diff_key(ClinicalSession::TYPES, array_flip(ClinicalSession::MEDICAL_TYPES));
        $requested = (string) $request->query('tipo', '');
        $defaultType = array_key_exists($requested, $types) ? $requested : ($canMedical ? 'consulta_medica' : array_key_first($types));

        return Inertia::render('residentes/sesion-nueva', [
            'resident' => ['id' => $resident->id, 'folio' => $resident->folio, 'full_name' => $resident->fullName()],
            'types' => $this->options($types),
            'medicalTypes' => $canMedical ? ClinicalSession::MEDICAL_TYPES : [],
            'physicians' => $canMedical ? array_column($this->staffOptions([Role::Medico]), 'value') : [],
            'withdrawalRisk' => $this->options(MedicalAssessment::WITHDRAWAL_RISK),
            'vitals' => collect(MedicalAssessment::VITALS)->map(fn (array $v, string $key) => [
                'key' => $key, 'label' => $v[0], 'unit' => $v[1], 'min' => $v[2], 'max' => $v[3],
            ])->values(),
            'allergies' => $canMedical ? $resident->medicalHistory?->allergies : null,
            'attendance' => $this->options(ClinicalSession::ATTENDANCE),
            'evolution' => $this->options(ClinicalSession::EVOLUTION),
            'therapists' => $staff,
            'defaults' => [
                'type' => $defaultType,
                'therapist_id' => collect($staff)->contains('value', $userId) ? $userId : ($resident->therapist_id ?? ''),
                'session_date' => now()->toDateString(),
                'session_time' => now()->format('H:i'),
            ],
        ]);
    }

    public function store(Request $request, Resident $resident): RedirectResponse
    {
        Gate::authorize('writeClinical', $resident);

        $data = $request->validate([
            'type' => ['required', Rule::in(array_keys(ClinicalSession::TYPES))],
            'therapist_id' => ['required', 'integer', Rule::in($this->staff()->pluck('id')->all())],
            'session_date' => ['required', 'date', 'before_or_equal:today', 'after_or_equal:'.$resident->admission_date->toDateString()],
            'session_time' => ['nullable', 'date_format:H:i'],
            'duration_minutes' => ['nullable', 'integer', 'min:5', 'max:480'],
            'attendance' => ['required', Rule::in(array_keys(ClinicalSession::ATTENDANCE))],
            'evolution' => ['nullable', Rule::in(array_keys(ClinicalSession::EVOLUTION))],
            'note' => ['required', 'string', 'max:20000'],
            'agreements' => ['nullable', 'string', 'max:5000'],
            'next_session_date' => ['nullable', 'date', 'after_or_equal:today'],
            'next_session_time' => ['nullable', 'required_with:next_session_date', 'date_format:H:i'],
            'notify_director' => ['boolean'],
        ], [
            'note.required' => 'Escribe la nota de la sesión antes de guardar.',
        ], [
            'type' => 'tipo de sesión',
            'therapist_id' => 'profesional que atiende',
            'session_date' => 'fecha',
            'session_time' => 'hora',
            'duration_minutes' => 'duración',
            'attendance' => 'asistencia',
            'evolution' => 'evolución',
            'note' => 'nota de la sesión',
            'agreements' => 'acuerdos',
            'next_session_date' => 'fecha de la próxima sesión',
            'next_session_time' => 'hora de la próxima sesión',
        ]);

        $medical = in_array($data['type'], ClinicalSession::MEDICAL_TYPES, true)
            ? $this->validateMedical($request, $resident, (int) $data['therapist_id'])
            : null;

        $session = DB::transaction(function () use ($data, $medical, $resident, $request) {
            $session = ClinicalSession::create([
                ...$data,
                'resident_id' => $resident->id,
                'recorded_by' => $request->user()->id,
                'notify_director' => (bool) ($data['notify_director'] ?? false),
            ]);

            if ($medical !== null) {
                $session->assessment()->create([...$medical, 'resident_id' => $resident->id]);
            }

            // La cita pendiente de ese día queda atendida; si no había, se agrega a la agenda.
            // Las médicas atienden la siguiente cita médica pendiente del mismo tipo aunque se haya movido de día.
            $isMedical = $medical !== null;
            $appointment = $resident->appointments()
                ->where('status', 'pendiente')
                ->when($isMedical, fn ($q) => $q->where('type', $data['type'])
                    ->whereDate('scheduled_at', '<=', CarbonImmutable::parse($data['session_date'])->addDays(7)->toDateString()))
                ->when(! $isMedical, fn ($q) => $q->whereDate('scheduled_at', $data['session_date']))
                ->orderBy('scheduled_at')
                ->first()
                ?? ($isMedical ? $resident->appointments()
                    ->where('status', 'pendiente')
                    ->whereDate('scheduled_at', $data['session_date'])
                    ->orderBy('scheduled_at')
                    ->first() : null);

            $status = ResidentAppointment::statusForAttendance($data['attendance']);

            if ($appointment) {
                $appointment->update(['status' => $status, 'clinical_session_id' => $session->id]);
            } else {
                ResidentAppointment::create([
                    'resident_id' => $resident->id,
                    'type' => $data['type'],
                    'therapist_id' => $data['therapist_id'],
                    'scheduled_at' => CarbonImmutable::parse($data['session_date'].' '.($data['session_time'] ?? '09:00')),
                    'status' => $status,
                    'clinical_session_id' => $session->id,
                ]);
            }

            MedicalFollowUp::afterSession($session, $appointment);

            if (! empty($data['next_session_date'])) {
                ResidentAppointment::create([
                    'resident_id' => $resident->id,
                    'type' => $data['type'],
                    'therapist_id' => $data['therapist_id'],
                    'scheduled_at' => CarbonImmutable::parse($data['next_session_date'].' '.$data['next_session_time']),
                    'status' => 'pendiente',
                    'source_session_id' => $session->id,
                ]);
            }

            return $session;
        });

        Audit::log('created', $session, "registró una sesión ({$session->typeLabel()}) en el expediente {$resident->folio}");

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Sesión registrada. Se agregó al expediente del residente.']);

        return redirect("/residentes/{$resident->id}?tab=sesiones");
    }

    public function show(Resident $resident, ClinicalSession $session): Response
    {
        abort_unless($session->resident_id === $resident->id, 404);
        Gate::authorize('view', $session);

        $session->load(['therapist:id,name', 'recorder:id,name', 'assessment']);
        $a = $session->assessment;

        Audit::log('viewed', $session, "consultó una nota de sesión del expediente {$resident->folio}");

        return Inertia::render('residentes/sesion', [
            'resident' => ['id' => $resident->id, 'folio' => $resident->folio, 'full_name' => $resident->fullName()],
            'session' => [
                'id' => $session->id,
                'type_label' => $session->typeLabel(),
                'therapist' => $session->therapist?->name,
                'recorded_by' => $session->recorder?->name,
                'date' => $session->session_date->toDateString(),
                'time' => $session->session_time ? substr($session->session_time, 0, 5) : null,
                'duration_minutes' => $session->duration_minutes,
                'attendance_label' => ClinicalSession::ATTENDANCE[$session->attendance] ?? $session->attendance,
                'evolution' => $session->evolution,
                'evolution_label' => $session->evolution ? (ClinicalSession::EVOLUTION[$session->evolution] ?? $session->evolution) : null,
                'note' => $session->note,
                'agreements' => $session->agreements,
                'next_session' => $session->next_session_date
                    ? $session->next_session_date->toDateString().' '.substr((string) $session->next_session_time, 0, 5)
                    : null,
                'created_at' => $session->created_at?->toIso8601String(),
                'medical' => $a ? [
                    'vitals' => $a->vitals(),
                    'chief_complaint' => $a->chief_complaint,
                    'physical_exam' => $a->physical_exam,
                    'diagnosis' => $a->diagnosis,
                    'withdrawal_risk' => $a->withdrawal_risk ? (MedicalAssessment::WITHDRAWAL_RISK[$a->withdrawal_risk] ?? $a->withdrawal_risk) : null,
                ] : null,
            ],
        ]);
    }

    /**
     * Datos médicos de una valoración o consulta: solo el médico asignado, y quien atiende debe
     * ser médico. Signos vitales opcionales (con rangos fisiológicos), diagnóstico obligatorio.
     *
     * @return array<string, mixed>
     */
    private function validateMedical(Request $request, Resident $resident, int $therapistId): array
    {
        Gate::authorize('writeMedical', $resident);

        if (! in_array($therapistId, $this->staff([Role::Medico])->pluck('id')->all(), true)) {
            throw ValidationException::withMessages(['therapist_id' => 'Una consulta o valoración médica la atiende un médico.']);
        }

        $rules = [];
        $names = [];
        foreach (MedicalAssessment::VITALS as $field => [$label, $unit, $min, $max]) {
            $numeric = in_array($field, ['temperature', 'weight_kg'], true) ? 'numeric' : 'integer';
            $rules[$field] = ['nullable', $numeric, "min:{$min}", "max:{$max}"];
            $names[$field] = mb_strtolower($label);
        }
        $rules['systolic'][] = 'required_with:diastolic';
        $rules['diastolic'][] = 'required_with:systolic';
        $rules['diastolic'][] = 'lt:systolic';

        return $request->validate([
            ...$rules,
            'chief_complaint' => ['nullable', 'string', 'max:5000'],
            'physical_exam' => ['nullable', 'string', 'max:10000'],
            'diagnosis' => ['required', 'string', 'max:5000'],
            'withdrawal_risk' => ['nullable', Rule::in(array_keys(MedicalAssessment::WITHDRAWAL_RISK))],
        ], [
            'diagnosis.required' => 'Escribe la impresión diagnóstica.',
            'diastolic.lt' => 'La tensión diastólica debe ser menor que la sistólica.',
        ], [
            ...$names,
            'chief_complaint' => 'motivo de consulta',
            'physical_exam' => 'exploración física',
            'diagnosis' => 'impresión diagnóstica',
            'withdrawal_risk' => 'datos de abstinencia',
        ]);
    }
}
