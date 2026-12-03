<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Datos médicos de una sesión de valoración o consulta: signos vitales, motivo, exploración
 * y diagnóstico. Los textos van cifrados; los signos vitales no, para poder graficarlos.
 *
 * @property int $id
 * @property int $resident_id
 * @property int $clinical_session_id
 * @property int|null $systolic
 * @property int|null $diastolic
 * @property int|null $heart_rate
 * @property int|null $respiratory_rate
 * @property string|null $temperature
 * @property int|null $oxygen_saturation
 * @property string|null $weight_kg
 * @property int|null $height_cm
 * @property int|null $glucose
 * @property string|null $chief_complaint
 * @property string|null $physical_exam
 * @property string|null $diagnosis
 * @property string|null $withdrawal_risk
 */
class MedicalAssessment extends Model
{
    use BelongsToOrganization;

    public const WITHDRAWAL_RISK = [
        'sin_datos' => 'Sin datos de abstinencia',
        'leve' => 'Abstinencia leve',
        'moderado' => 'Abstinencia moderada',
        'severo' => 'Abstinencia severa',
    ];

    /** Signos vitales: campo => [etiqueta, unidad, mínimo, máximo]. */
    public const VITALS = [
        'systolic' => ['Tensión sistólica', 'mmHg', 50, 260],
        'diastolic' => ['Tensión diastólica', 'mmHg', 30, 160],
        'heart_rate' => ['Frecuencia cardiaca', 'lpm', 20, 250],
        'respiratory_rate' => ['Frecuencia respiratoria', 'rpm', 4, 60],
        'temperature' => ['Temperatura', '°C', 30, 44],
        'oxygen_saturation' => ['Saturación de oxígeno', '%', 50, 100],
        'weight_kg' => ['Peso', 'kg', 20, 300],
        'height_cm' => ['Talla', 'cm', 100, 230],
        'glucose' => ['Glucosa capilar', 'mg/dL', 20, 700],
    ];

    protected $guarded = ['id', 'organization_id'];

    protected function casts(): array
    {
        return [
            'chief_complaint' => 'encrypted',
            'physical_exam' => 'encrypted',
            'diagnosis' => 'encrypted',
            'temperature' => 'decimal:1',
            'weight_kg' => 'decimal:1',
        ];
    }

    /** @return BelongsTo<ClinicalSession, $this> */
    public function session(): BelongsTo
    {
        return $this->belongsTo(ClinicalSession::class, 'clinical_session_id');
    }

    /** @return BelongsTo<Resident, $this> */
    public function resident(): BelongsTo
    {
        return $this->belongsTo(Resident::class);
    }

    /**
     * Signos vitales capturados, listos para mostrar.
     *
     * @return list<array{key: string, label: string, value: string}>
     */
    public function vitals(): array
    {
        $out = [];
        if ($this->systolic && $this->diastolic) {
            $out[] = ['key' => 'blood_pressure', 'label' => 'Tensión arterial', 'value' => "{$this->systolic}/{$this->diastolic} mmHg"];
        }
        foreach (self::VITALS as $field => [$label, $unit]) {
            if (in_array($field, ['systolic', 'diastolic'], true) || $this->{$field} === null) {
                continue;
            }
            $value = (string) $this->{$field};
            if (str_contains($value, '.')) {
                $value = rtrim(rtrim($value, '0'), '.');
            }
            $out[] = ['key' => $field, 'label' => $label, 'value' => $value.($unit === '%' ? '%' : " {$unit}")];
        }
        if ($this->weight_kg && $this->height_cm) {
            $bmi = (float) $this->weight_kg / (($this->height_cm / 100) ** 2);
            $out[] = ['key' => 'bmi', 'label' => 'IMC', 'value' => number_format($bmi, 1)];
        }

        return $out;
    }
}
