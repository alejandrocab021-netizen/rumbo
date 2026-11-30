<?php

namespace App\Dashboard;

use App\Enums\Permission;
use App\Models\Agreement;
use App\Models\StaffEvent;
use App\Models\StaffMember;
use App\Models\User;

/** Panel de inicio: convenios por vencer, próximos eventos y bajas por aprobar. */
class PersonalSection implements DashboardSection
{
    public function key(): string
    {
        return 'personal';
    }

    public function order(): int
    {
        return 40;
    }

    public function visibleTo(User $user): bool
    {
        return (bool) current_organization()?->hasModule('personal')
            && $user->can(Permission::StaffView->value);
    }

    public function data(User $user): array
    {
        $canApprove = $user->can(Permission::StaffApproveExit->value)
            && current_organization()->hasModule('comite');

        return [
            'expiringAgreements' => Agreement::expiringSoon()->limit(5)->get()
                ->map(fn (Agreement $a) => [
                    'id' => $a->id,
                    'institution' => $a->institution,
                    'expires_on' => $a->expires_on->toDateString(),
                    'days_left' => (int) today()->diffInDays($a->expires_on),
                ])->values(),
            'upcomingEvents' => StaffEvent::upcoming()->limit(3)->get()
                ->map(fn (StaffEvent $e) => $e->toListArray())->values(),
            'pendingExits' => $canApprove
                ? StaffMember::query()->where('status', 'baja_pendiente')->orderBy('exit_requested_at')->get()
                    ->map(fn (StaffMember $m) => [
                        'id' => $m->id,
                        'name' => $m->name,
                        'position' => $m->position ?? $m->activityLabel(),
                        'exit_date' => $m->exit_date?->toDateString(),
                    ])->values()
                : null,
        ];
    }
}
