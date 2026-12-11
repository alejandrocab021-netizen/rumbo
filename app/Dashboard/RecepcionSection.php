<?php

namespace App\Dashboard;

use App\Enums\Role;
use App\Models\User;

/** Panel de Recepción: solo el acceso al asistente de nuevo ingreso. */
class RecepcionSection implements DashboardSection
{
    public function key(): string
    {
        return 'recepcion';
    }

    public function order(): int
    {
        return 1;
    }

    public function visibleTo(User $user): bool
    {
        return $user->hasRole(Role::Recepcion) && (bool) current_organization()?->hasModule('residencia');
    }

    public function data(User $user): array
    {
        return [];
    }
}
