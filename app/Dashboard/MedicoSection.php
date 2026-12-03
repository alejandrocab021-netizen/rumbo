<?php

namespace App\Dashboard;

use App\Enums\Role;
use App\Models\ClinicalSession;
use App\Models\MedicalAssessment;
use App\Models\MedicationAdministration;
use App\Models\Prescription;
use App\Models\Resident;
use App\Models\ResidentAppointment;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Panel de inicio del médico: sus pacientes, valoraciones pendientes, agenda médica de hoy,
 * medicamentos por suministrar y alertas de seguimiento. Sustituye al panel general de Residentes.
 */
class MedicoSection implements DashboardSection
{
    public function key(): string
    {
        return 'medico';
    }

    public function order(): int
    {
        return 5;
    }

    public function visibleTo(User $user): bool
    {
        return $user->hasRole(Role::Medico)
            && (bool) current_organization()?->hasModule('residencia');
    }

    public function data(User $user): array
    {
        $today = now();

        /** @var Builder<Resident> $mine */
        $mine = Resident::query()->active()->where('physician_id', $user->id);

        // Activos sin valoración médica (de ingreso) registrada: los míos y los que no tienen médico.
        $pendingAssessment = Resident::query()->active()
            ->where(fn ($q) => $q->where('physician_id', $user->id)->orWhereNull('physician_id'))
            ->whereDoesntHave('clinicalSessions', fn ($q) => $q->where('type', 'valoracion_medica')->where('attendance', 'asistio'))
            ->with('bed:id,label')
            ->orderBy('admission_date')
            ->get();

        $agenda = ResidentAppointment::query()
            ->with('resident:id,folio,first_name,last_name')
            ->whereIn('type', ClinicalSession::MEDICAL_TYPES)
            ->where('therapist_id', $user->id)
            ->whereBetween('scheduled_at', [$today->startOfDay(), $today->endOfDay()])
            ->where('status', '!=', 'cancelada')
            ->orderBy('scheduled_at')
            ->get();

        $slots = collect(MedicationAdministration::slotsFor($today));
        $pendingSlots = $slots->where('status', 'pendiente')->values();
        $now = $today->format('H:i');
        $folios = Resident::query()->whereIn('id', $pendingSlots->pluck('resident_id')->unique())
            ->get(['id', 'folio', 'first_name', 'last_name'])->keyBy('id');

        // Última valoración o consulta por residente con abstinencia moderada o severa.
        $alerts = MedicalAssessment::query()
            ->with(['resident:id,folio,first_name,last_name,physician_id,status', 'session:id,session_date'])
            ->whereIn('withdrawal_risk', ['moderado', 'severo'])
            ->whereHas('resident', fn ($q) => $q->active()->where('physician_id', $user->id))
            ->latest('id')
            ->get()
            ->unique('resident_id')
            ->filter(fn (MedicalAssessment $a) => ! MedicalAssessment::query()
                ->where('resident_id', $a->resident_id)
                ->where('id', '>', $a->id)
                ->exists())
            ->values();

        $ending = Prescription::query()
            ->with('resident:id,folio,first_name,last_name')
            ->activeOn($today)
            ->whereNotNull('end_date')
            ->whereDate('end_date', '<=', $today->addDays(3)->toDateString())
            ->whereHas('resident', fn ($q) => $q->active()->where('physician_id', $user->id))
            ->orderBy('end_date')
            ->get();

        return [
            'patients' => (clone $mine)->count(),
            'patient_options' => (clone $mine)->orderBy('folio')->get(['id', 'folio', 'first_name', 'last_name'])
                ->map(fn (Resident $r) => ['value' => $r->id, 'label' => "{$r->folio} · {$r->fullName()}"])->values(),
            'pending_assessments' => $pendingAssessment->map(fn (Resident $r) => [
                'id' => $r->id,
                'folio' => $r->folio,
                'name' => $r->fullName(),
                'bed' => $r->bed?->label,
                'days' => (int) $r->admission_date->diffInDays($today->startOfDay()),
                'unassigned' => $r->physician_id === null,
            ])->values(),
            'agenda' => $agenda->map(fn (ResidentAppointment $a) => [
                'id' => $a->id,
                'resident_id' => $a->resident_id,
                'time' => $a->scheduled_at->format('H:i'),
                'title' => (ClinicalSession::TYPES[$a->type] ?? $a->type).' · '.($a->resident->folio ?? ''),
                'name' => $a->resident->fullName(),
                'type' => $a->type,
                'status' => $a->status,
                'status_label' => ResidentAppointment::STATUSES[$a->status] ?? $a->status,
            ])->values(),
            'meds' => [
                'total' => $slots->count(),
                'pending' => $pendingSlots->count(),
                'overdue' => $pendingSlots->filter(fn (array $s) => $s['time'] < $now)->count(),
                'next' => $pendingSlots->take(6)->map(fn (array $s) => [
                    'key' => $s['prescription_id'].'-'.$s['time'],
                    'resident_id' => $s['resident_id'],
                    'folio' => $folios->get($s['resident_id'])?->folio,
                    'time' => $s['time'],
                    'medication' => $s['medication'],
                    'dose' => $s['dose'],
                    'overdue' => $s['time'] < $now,
                ])->values(),
            ],
            'alerts' => [
                ...$alerts->map(fn (MedicalAssessment $a) => [
                    'key' => 'w'.$a->id,
                    'resident_id' => $a->resident_id,
                    'title' => ($a->resident->folio ?? '').' · '.MedicalAssessment::WITHDRAWAL_RISK[$a->withdrawal_risk ?? 'moderado'],
                    'detail' => 'Última valoración del '.$a->session?->session_date->translatedFormat('j M'),
                    'tone' => $a->withdrawal_risk === 'severo' ? 'danger' : 'warning',
                ])->all(),
                ...$ending->map(fn (Prescription $p) => [
                    'key' => 'p'.$p->id,
                    'resident_id' => $p->resident_id,
                    'title' => ($p->resident->folio ?? '').' · '.$p->medication.' termina',
                    'detail' => 'El '.$p->end_date?->translatedFormat('j M').'; revisa si se renueva.',
                    'tone' => 'info',
                ])->all(),
            ],
        ];
    }
}
