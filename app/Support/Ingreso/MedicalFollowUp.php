<?php

namespace App\Support\Ingreso;

use App\Models\ClinicalSession;
use App\Models\ResidentAppointment;
use App\Models\ResidentCharge;
use Carbon\CarbonImmutable;

/**
 * Cadena de seguimiento médico: la valoración inicial programa la consulta a 1 mes, y esa,
 * la consulta a 15 días. Después solo hay más si el médico las programa.
 * Cada valoración o consulta realizada genera su cargo a la familia (precio por defecto del centro).
 */
class MedicalFollowUp
{
    public const NEXT = [
        'inicial' => ['sequence' => 'mes', 'months' => 1, 'days' => 0],
        'mes' => ['sequence' => 'quincena', 'months' => 0, 'days' => 15],
    ];

    public const SEQUENCE_LABELS = [
        'inicial' => 'Valoración de ingreso',
        'mes' => 'Seguimiento a 1 mes',
        'quincena' => 'Seguimiento a 15 días',
    ];

    /** Se llama al registrar una sesión médica, con la cita que atendió (si había). */
    public static function afterSession(ClinicalSession $session, ?ResidentAppointment $appointment): void
    {
        if (! in_array($session->type, ClinicalSession::MEDICAL_TYPES, true) || $session->attendance !== 'asistio') {
            return;
        }

        $resident = $session->resident;

        ResidentCharge::chargeDefault($resident, $session->type, [
            'clinical_session_id' => $session->id,
            'charged_at' => $session->session_date->toDateString(),
        ]);

        // La valoración sin cita de la cadena cuenta como la inicial (expedientes anteriores al módulo).
        $sequence = $appointment?->sequence ?? ($session->type === 'valoracion_medica' ? 'inicial' : null);
        $next = self::NEXT[$sequence] ?? null;

        if ($next === null || $resident->appointments()->where('sequence', $next['sequence'])->where('status', 'pendiente')->exists()) {
            return;
        }

        $time = $session->session_time ? substr($session->session_time, 0, 5) : '09:00';
        $date = CarbonImmutable::parse($session->session_date->toDateString().' '.$time)
            ->addMonthsNoOverflow($next['months'])
            ->addDays($next['days']);

        ResidentAppointment::create([
            'resident_id' => $resident->id,
            'type' => 'consulta_medica',
            'therapist_id' => $resident->physician_id ?? $session->therapist_id,
            'scheduled_at' => $date,
            'status' => 'pendiente',
            'sequence' => $next['sequence'],
            'source_session_id' => $session->id,
        ]);
    }
}
