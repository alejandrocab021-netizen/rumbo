<?php

namespace App\Enums;

/**
 * Roles de una persona dentro de un centro (organización).
 * Los permisos de cada rol viven aquí para que sean fáciles de revisar.
 */
enum Role: string
{
    case Admin = 'admin';                 // Administración del centro (configura todo)
    case Consejo = 'consejo';             // Consejo Directivo
    case Comite = 'comite';               // Comité de Vigilancia
    case Terapeuta = 'terapeuta';         // Personal clínico: expedientes asignados
    case Medico = 'medico';               // Personal clínico: consultas, historia médica y medicación
    case Administrativo = 'administrativo'; // Altas y cobros
    case Recepcion = 'recepcion';         // Captura de nuevos ingresos (solo ve el asistente)
    case Voluntario = 'voluntario';       // Acceso mínimo

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Administración',
            self::Consejo => 'Consejo Directivo',
            self::Comite => 'Comité de Vigilancia',
            self::Terapeuta => 'Terapeuta',
            self::Medico => 'Médico',
            self::Administrativo => 'Administrativo',
            self::Recepcion => 'Recepción',
            self::Voluntario => 'Voluntario',
        };
    }

    /** Roles que trabajan con datos clínicos. */
    public function isClinical(): bool
    {
        return in_array($this, [self::Terapeuta, self::Medico], true);
    }

    /** Roles a los que se les exige verificación en dos pasos (si RUMBO_REQUIRE_2FA=true). */
    public function requiresTwoFactor(): bool
    {
        return in_array($this, [self::Admin, self::Consejo, self::Comite, self::Terapeuta, self::Medico, self::Administrativo, self::Recepcion], true);
    }

    /** @return list<Permission> */
    public function permissions(): array
    {
        return match ($this) {
            self::Admin => Permission::cases(),
            self::Consejo => [
                Permission::ResidentsView, Permission::FinanceView, Permission::FinanceManage,
                Permission::StaffView, Permission::StaffManage, Permission::PrivacyView, Permission::PrivacyManage,
                Permission::InventoryView,
            ],
            self::Comite => [
                Permission::ResidentsView, Permission::FinanceView, Permission::FinanceReview,
                Permission::StaffView, Permission::StaffApproveExit, Permission::PrivacyView,
                Permission::InventoryView,
            ],
            self::Terapeuta => [
                Permission::ResidentsView, Permission::ClinicalView, Permission::ClinicalWrite,
            ],
            self::Medico => [
                Permission::ResidentsView, Permission::ClinicalView, Permission::ClinicalWrite,
                Permission::MedicalWrite, Permission::MedicationPrescribe, Permission::MedicationManage,
                Permission::InventoryView, Permission::InventoryMove,
            ],
            self::Administrativo => [
                Permission::ResidentsView, Permission::ResidentsManage, Permission::AdmissionsCreate,
                Permission::FinanceView, Permission::FinanceManage, Permission::StaffView, Permission::InventoryView, Permission::InventoryMove, Permission::InventoryManage,
            ],
            self::Recepcion => [Permission::AdmissionsCreate],
            self::Voluntario => [],
        };
    }

    public function can(Permission $permission): bool
    {
        return in_array($permission, $this->permissions(), true);
    }

    /** @return list<array{value: string, label: string}> */
    public static function options(): array
    {
        return array_map(fn (self $r) => ['value' => $r->value, 'label' => $r->label()], self::cases());
    }
}
