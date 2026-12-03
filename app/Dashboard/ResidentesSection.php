<?php

namespace App\Dashboard;

use App\Enums\Permission;
use App\Enums\Role;
use App\Models\Bed;
use App\Models\ClinicalSession;
use App\Models\MedicationAdministration;
use App\Models\ResidenceArea;
use App\Models\Resident;
use App\Models\ResidentAppointment;
use App\Models\User;

/** Panel de inicio: residentes activos, ocupación, sesiones y agenda de hoy, medicación pendiente. */
class ResidentesSection implements DashboardSection
{
    public function key(): string
    {
        return 'residentes';
    }

    public function order(): int
    {
        return 10;
    }

    public function visibleTo(User $user): bool
    {
        // El médico tiene su propio panel (MedicoSection).
        return $user->can(Permission::ResidentsView->value)
            && ! $user->hasRole(Role::Medico)
            && (bool) current_organization()?->hasModule('residencia');
    }

    public function data(User $user): array
    {
        $today = now();

        $active = Resident::query()->active()->count();

        $areas = ResidenceArea::query()
            ->withCount([
                'beds as total' => fn ($q) => $q->where('active', true),
                'beds as occupied' => fn ($q) => $q->whereHas('occupant'),
            ])
            ->orderBy('sort_order')->orderBy('name')
            ->get()
            ->map(fn (ResidenceArea $a) => ['name' => $a->name, 'occupied' => (int) $a->getAttribute('occupied'), 'total' => (int) $a->getAttribute('total')]);

        $bedsTotal = Bed::query()->where('active', true)->count() ?: (int) (current_organization()->beds_total ?? 0);

        $appointments = ResidentAppointment::query()
            ->with(['resident:id,folio', 'therapist:id,name'])
            ->whereBetween('scheduled_at', [$today->startOfDay(), $today->endOfDay()])
            ->where('status', '!=', 'cancelada')
            ->orderBy('scheduled_at')
            ->get();

        $slots = collect(MedicationAdministration::slotsFor($today));

        return [
            'active' => $active,
            'beds_total' => $bedsTotal,
            'occupancy' => $bedsTotal > 0 ? (int) round($active / $bedsTotal * 100) : null,
            'sessions_scheduled' => $appointments->count(),
            'sessions_done' => $appointments->where('status', 'realizada')->count(),
            'agenda' => $appointments->take(8)->map(fn (ResidentAppointment $a) => [
                'id' => $a->id,
                'resident_id' => $a->resident_id,
                'time' => $a->scheduled_at->format('H:i'),
                'title' => (ClinicalSession::TYPES[$a->type] ?? $a->type).' · '.($a->resident->folio ?? ''),
                'therapist' => $a->therapist?->name,
                'status' => $a->status,
                'status_label' => ResidentAppointment::STATUSES[$a->status] ?? $a->status,
            ])->values(),
            'meds_pending' => $slots->where('status', 'pendiente')->count(),
            'meds_next' => $slots->where('status', 'pendiente')->first()['time'] ?? null,
            'areas' => $areas,
        ];
    }
}
