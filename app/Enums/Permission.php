<?php

namespace App\Enums;

/**
 * Permisos del sistema. Cada uno se registra como Gate con su mismo valor,
 * así que en código se usa: Gate::authorize(Permission::FinanceManage->value)
 * o $user->can('finance.manage').
 */
enum Permission: string
{
    case SettingsManage = 'settings.manage';          // Configuración del centro
    case UsersManage = 'users.manage';                // Cuentas de acceso y roles

    case ResidentsView = 'residents.view';            // Ver listado y datos generales
    case ResidentsManage = 'residents.manage';        // Ingresos, egresos, camas
    case AdmissionsCreate = 'admissions.create';      // Capturar un nuevo ingreso (Recepción solo ve esto)
    case ClinicalView = 'clinical.view';              // Notas clínicas (además debe estar asignado)
    case ClinicalWrite = 'clinical.write';            // Registrar sesiones y notas
    case MedicalWrite = 'medical.write';              // Consultas y valoraciones médicas, historia médica (además debe estar asignado)
    case MedicationPrescribe = 'medication.prescribe'; // Prescribir y suspender medicamentos (además debe estar asignado)
    case MedicationManage = 'medication.manage';      // Ver y registrar las tomas del día

    case FinanceView = 'finance.view';
    case FinanceManage = 'finance.manage';            // Movimientos, recibos, cierres
    case FinanceReview = 'finance.review';            // Firma de revisión del Comité

    case StaffView = 'staff.view';
    case StaffManage = 'staff.manage';                // Altas, eventos y convenios
    case StaffApproveExit = 'staff.approve-exit';     // Aprobar bajas (Comité)

    case PrivacyView = 'privacy.view';
    case PrivacyManage = 'privacy.manage';            // ARCO, aviso, consentimientos

    case InventoryView = 'inventory.view';            // Ver existencias y activos
    case InventoryMove = 'inventory.move';            // Registrar entradas y salidas de consumibles
    case InventoryManage = 'inventory.manage';        // Artículos, activos y categorías
}
