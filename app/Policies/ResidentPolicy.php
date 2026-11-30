<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\Resident;
use App\Models\User;

/**
 * Acceso al expediente de un residente.
 * - Datos generales: residents.view.
 * - Datos clínicos (notas, sustancia, motivo de ingreso, plan): clinical.view y estar asignado
 *   (terapeuta asignado, médico responsable o responsable de un elemento activo del plan).
 *   Administración, Consejo y Administrativo ven el expediente general, pero no lo clínico.
 */
class ResidentPolicy
{
    public function view(User $user, Resident $resident): bool
    {
        return $user->hasPermission(Permission::ResidentsView);
    }

    public function viewClinical(User $user, Resident $resident): bool
    {
        return $user->hasPermission(Permission::ClinicalView) && $resident->isAssignedTo($user);
    }

    /** Registrar sesiones y modificar el plan de tratamiento. */
    public function writeClinical(User $user, Resident $resident): bool
    {
        return $user->hasPermission(Permission::ClinicalWrite)
            && $resident->isActive()
            && $resident->isAssignedTo($user);
    }

    /** Ver la medicación: quien la administra o el personal clínico asignado. */
    public function viewMedication(User $user, Resident $resident): bool
    {
        return $user->hasPermission(Permission::MedicationManage) || $this->viewClinical($user, $resident);
    }

    public function manageMedication(User $user, Resident $resident): bool
    {
        return $user->hasPermission(Permission::MedicationManage);
    }

    /** Ingresos, egresos, programa y ficha. */
    public function manage(User $user, Resident $resident): bool
    {
        return $user->hasPermission(Permission::ResidentsManage);
    }
}
