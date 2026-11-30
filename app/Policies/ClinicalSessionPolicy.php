<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\ClinicalSession;
use App\Models\User;

/**
 * La nota de una sesión la ve el personal asignado al residente o quien registró / impartió
 * la sesión, siempre con el permiso clinical.view.
 */
class ClinicalSessionPolicy
{
    public function view(User $user, ClinicalSession $session): bool
    {
        if (! $user->hasPermission(Permission::ClinicalView)) {
            return false;
        }

        if ($session->recorded_by === $user->id || $session->therapist_id === $user->id) {
            return true;
        }

        return $session->resident !== null && $session->resident->isAssignedTo($user);
    }
}
