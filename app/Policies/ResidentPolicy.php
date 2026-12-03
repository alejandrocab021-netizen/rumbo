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
 * - Datos personales (ingreso, asignación, egreso): residents.manage. El personal clínico,
 *   incluido el médico, no los edita.
 * - Lo médico (consultas, historia médica, prescripción): el médico asignado.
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

    /** Consultas y valoraciones médicas, e historia médica: el médico asignado al residente. */
    public function writeMedical(User $user, Resident $resident): bool
    {
        return $user->hasPermission(Permission::MedicalWrite)
            && $resident->isActive()
            && $resident->isAssignedTo($user);
    }

    /** Prescribir o suspender medicamentos: el médico asignado al residente. */
    public function prescribe(User $user, Resident $resident): bool
    {
        return $user->hasPermission(Permission::MedicationPrescribe)
            && $resident->isActive()
            && $resident->isAssignedTo($user);
    }

    /** Ver la medicación: quien registra las tomas o el personal clínico asignado. */
    public function viewMedication(User $user, Resident $resident): bool
    {
        return $user->hasPermission(Permission::MedicationManage) || $this->viewClinical($user, $resident);
    }

    /** Registrar las tomas del día (administrado / omitido). */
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
