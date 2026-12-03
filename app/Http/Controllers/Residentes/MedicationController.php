<?php

namespace App\Http\Controllers\Residentes;

use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Models\MedicationAdministration;
use App\Models\Prescription;
use App\Models\Resident;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** Prescripciones (médico asignado) y registro diario de las tomas (médico y administración). */
class MedicationController extends Controller
{
    /** Tomas del día de todos los residentes activos, por horario, para registrarlas en el turno. */
    public function today(Request $request): Response
    {
        Gate::authorize(Permission::MedicationManage->value);

        $user = $request->user();
        $today = now();
        $slots = collect(MedicationAdministration::slotsFor($today));

        $residents = Resident::query()
            ->whereIn('id', $slots->pluck('resident_id')->unique())
            ->with(['bed:id,label', 'medicalHistory:id,resident_id,allergies'])
            ->get()
            ->keyBy('id');

        Audit::log('viewed', null, 'consultó la medicación del día');

        return Inertia::render('residentes/medicacion', [
            'date' => $today->toDateString(),
            'now' => $today->format('H:i'),
            'slots' => $slots->map(function (array $slot) use ($residents, $user) {
                /** @var Resident|null $r */
                $r = $residents->get($slot['resident_id']);

                return [
                    ...$slot,
                    'resident' => $r ? [
                        'id' => $r->id,
                        'folio' => $r->folio,
                        'full_name' => $r->fullName(),
                        'bed' => $r->bed?->label,
                        'has_allergies' => filled($r->medicalHistory?->allergies),
                        'mine' => $r->physician_id === $user->id,
                    ] : null,
                ];
            })->values(),
        ]);
    }

    public function store(Request $request, Resident $resident): RedirectResponse
    {
        Gate::authorize('prescribe', $resident);
        $this->ensureActive($resident);

        $data = $request->validate([
            'medication' => ['required', 'string', 'max:150'],
            'dose' => ['required', 'string', 'max:150'],
            'schedule' => ['required', 'array', 'min:1', 'max:8'],
            'schedule.*' => ['required', 'date_format:H:i', 'distinct'],
            'start_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'instructions' => ['nullable', 'string', 'max:1000'],
        ], [], [
            'medication' => 'medicamento',
            'dose' => 'dosis',
            'schedule' => 'horarios',
            'schedule.*' => 'horario',
            'start_date' => 'fecha de inicio',
            'end_date' => 'fecha de término',
            'instructions' => 'indicaciones',
        ]);

        $schedule = collect($data['schedule'])->sort()->values()->all();

        $prescription = $resident->prescriptions()->create([
            ...$data,
            'schedule' => $schedule,
            'prescribed_by' => $request->user()->id,
            'active' => true,
        ]);

        Audit::log('created', $prescription, "registró una prescripción en el expediente {$resident->folio}");
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Prescripción registrada.']);

        return back();
    }

    /** Suspender una prescripción (deja de aparecer en la medicación del día). */
    public function suspend(Request $request, Resident $resident, Prescription $prescription): RedirectResponse
    {
        abort_unless($prescription->resident_id === $resident->id, 404);
        Gate::authorize('prescribe', $resident);

        $prescription->update([
            'active' => false,
            'end_date' => $prescription->end_date && $prescription->end_date->isPast() ? $prescription->end_date : now()->toDateString(),
        ]);

        Audit::log('updated', $prescription, "suspendió una prescripción del expediente {$resident->folio}");
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Prescripción suspendida.']);

        return back();
    }

    /** Registrar la toma de hoy: administrado, omitido o de vuelta a pendiente. */
    public function administer(Request $request, Resident $resident, Prescription $prescription): RedirectResponse
    {
        abort_unless($prescription->resident_id === $resident->id, 404);
        Gate::authorize('manageMedication', $resident);
        $this->ensureActive($resident);

        $data = $request->validate([
            'time' => ['required', Rule::in($prescription->schedule ?? [])],
            'status' => ['required', Rule::in(array_keys(MedicationAdministration::STATUSES))],
            'notes' => ['nullable', 'string', 'max:255'],
        ], [], ['time' => 'horario', 'status' => 'estado', 'notes' => 'observaciones']);

        $today = now();
        if (! $prescription->appliesOn($today)) {
            throw ValidationException::withMessages(['status' => 'La prescripción no está vigente hoy.']);
        }

        $done = $data['status'] !== 'pendiente';

        MedicationAdministration::updateOrCreate(
            ['prescription_id' => $prescription->id, 'date' => $today->toDateString(), 'scheduled_time' => $data['time']],
            [
                'resident_id' => $resident->id,
                'status' => $data['status'],
                'administered_by' => $done ? $request->user()->id : null,
                'administered_at' => $done ? $today : null,
                'notes' => $data['notes'] ?? null,
            ],
        );

        $label = mb_strtolower(MedicationAdministration::STATUSES[$data['status']]);
        Audit::log('updated', $prescription, "registró medicación {$label} ({$data['time']}) en el expediente {$resident->folio}");
        Inertia::flash('toast', ['type' => 'success', 'message' => "Toma de las {$data['time']} marcada como {$label}."]);

        return back();
    }

    private function ensureActive(Resident $resident): void
    {
        if (! $resident->isActive()) {
            throw ValidationException::withMessages(['medication' => 'El residente ya egresó.']);
        }
    }
}
