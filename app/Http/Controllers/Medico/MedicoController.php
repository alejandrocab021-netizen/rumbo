<?php

namespace App\Http\Controllers\Medico;

use App\Enums\Permission;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\ClinicalSession;
use App\Models\Prescription;
use App\Models\Resident;
use App\Support\Audit;
use App\Support\Inventario\Dispensing;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Accesos del médico: sus pacientes, pendientes de valoración, consultas registradas y recetas
 * vigentes. Las acciones (consulta, valoración, receta) se hacen en el expediente del residente.
 */
class MedicoController extends Controller
{
    /** Pacientes activos a cargo del médico, con su última atención médica y accesos directos. */
    public function patients(Request $request): Response
    {
        return $this->patientList($request, false);
    }

    /** Activos sin valoración médica realizada: los del médico y los que aún no tienen médico. */
    public function pending(Request $request): Response
    {
        return $this->patientList($request, true);
    }

    /** Consultas y valoraciones médicas registradas por el médico, con el atajo para registrar una nueva. */
    public function consultations(Request $request): Response
    {
        $this->authorizePhysician($request);
        $user = $request->user();

        $sessions = ClinicalSession::query()
            ->whereIn('type', ClinicalSession::MEDICAL_TYPES)
            ->where('therapist_id', $user->id)
            ->with(['resident:id,folio,first_name,last_name', 'assessment:id,clinical_session_id,diagnosis,withdrawal_risk'])
            ->orderByDesc('session_date')
            ->orderByDesc('id')
            ->limit(50)
            ->get();

        Audit::log('viewed', null, 'consultó sus consultas médicas');

        return Inertia::render('medico/consultas', [
            'patients' => $this->myPatients($user->id)
                ->map(fn (Resident $r) => ['value' => $r->id, 'label' => "{$r->folio} · {$r->fullName()}"])->values(),
            'sessions' => $sessions->map(fn (ClinicalSession $s) => [
                'id' => $s->id,
                'resident_id' => $s->resident_id,
                'resident' => $s->resident ? "{$s->resident->folio} · {$s->resident->fullName()}" : '—',
                'date' => $s->session_date->toDateString(),
                'type_label' => $s->typeLabel(),
                'attendance' => $s->attendance,
                'attendance_label' => ClinicalSession::ATTENDANCE[$s->attendance] ?? $s->attendance,
                'diagnosis' => $s->assessment?->diagnosis,
            ])->values(),
        ]);
    }

    /** Recetas vigentes de los pacientes del médico. */
    public function prescriptions(Request $request): Response
    {
        $this->authorizePhysician($request);
        $user = $request->user();
        $today = now();

        $prescriptions = Prescription::query()
            ->activeOn($today)
            ->whereHas('resident', fn ($q) => $q->active()->where('physician_id', $user->id))
            ->with(['resident:id,folio,first_name,last_name', 'inventoryItem:id,name,unit'])
            ->orderBy('resident_id')
            ->orderBy('id')
            ->get();
        $canDispense = Dispensing::allowedFor($user);
        $dispensed = $canDispense ? Dispensing::totals($prescriptions->pluck('id')->all()) : [];

        Audit::log('viewed', null, 'consultó las recetas vigentes de sus pacientes');

        return Inertia::render('medico/recetas', [
            'canDispense' => $canDispense,
            'inventory' => $canDispense ? Dispensing::itemOptions() : null,
            'prescriptions' => $prescriptions->map(fn (Prescription $p) => [
                'id' => $p->id,
                'resident_id' => $p->resident_id,
                'resident' => $p->resident ? "{$p->resident->folio} · {$p->resident->fullName()}" : '—',
                'medication' => $p->medication,
                'dose' => $p->dose,
                'schedule' => $p->schedule,
                'start_date' => $p->start_date->toDateString(),
                'end_date' => $p->end_date?->toDateString(),
                'ending_soon' => $p->end_date !== null && $p->end_date->lte($today->copy()->addDays(3)),
                'inventory_item_id' => $p->inventory_item_id,
                'dispensed' => $canDispense && $p->inventoryItem ? [
                    'item' => $p->inventoryItem->name,
                    'unit' => $p->inventoryItem->unit,
                    'quantity' => $dispensed[$p->id]['quantity'] ?? 0.0,
                    'last' => $dispensed[$p->id]['last'] ?? null,
                ] : null,
            ])->values(),
        ]);
    }

    private function patientList(Request $request, bool $pending): Response
    {
        $this->authorizePhysician($request);
        $user = $request->user();

        $query = $pending
            ? Resident::query()->pendingMedicalAssessment($user->id)
            : Resident::query()->active()->where('physician_id', $user->id);

        $residents = $query
            ->with(['bed:id,label', 'medicalHistory:id,resident_id,allergies'])
            ->withMax(['clinicalSessions as last_medical' => fn ($q) => $q->whereIn('type', ClinicalSession::MEDICAL_TYPES)
                ->where('attendance', 'asistio')], 'session_date')
            ->orderBy($pending ? 'admission_date' : 'folio')
            ->get();

        Audit::log('viewed', null, $pending ? 'consultó los pendientes de valoración médica' : 'consultó la lista de sus pacientes');

        return Inertia::render('medico/pacientes', [
            'view' => $pending ? 'pendientes' : 'pacientes',
            'counts' => [
                'pacientes' => Resident::query()->active()->where('physician_id', $user->id)->count(),
                'pendientes' => $pending ? $residents->count() : Resident::query()->pendingMedicalAssessment($user->id)->count(),
            ],
            'residents' => $residents->map(fn (Resident $r) => [
                'id' => $r->id,
                'folio' => $r->folio,
                'full_name' => $r->fullName(),
                'status' => $r->status,
                'status_label' => Resident::STATUSES[$r->status] ?? $r->status,
                'bed' => $r->bed?->label,
                'admission_date' => $r->admission_date->toDateString(),
                'last_medical' => $r->getAttribute('last_medical') ? substr((string) $r->getAttribute('last_medical'), 0, 10) : null,
                'has_allergies' => filled($r->medicalHistory?->allergies),
                'mine' => $r->physician_id === $user->id,
            ])->values(),
        ]);
    }

    /** @return Collection<int, Resident> */
    private function myPatients(int $userId): Collection
    {
        return Resident::query()->active()->where('physician_id', $userId)
            ->orderBy('folio')->get(['id', 'folio', 'first_name', 'last_name']);
    }

    /** Son listas personales del médico: se requiere el rol Médico, no basta con tener todos los permisos. */
    private function authorizePhysician(Request $request): void
    {
        Gate::authorize(Permission::MedicalWrite->value);
        abort_unless($request->user()->hasRole(Role::Medico), 403);
    }
}
