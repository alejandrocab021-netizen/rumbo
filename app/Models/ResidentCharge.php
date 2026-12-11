<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Cargo a la familia de un residente (valoración, consulta de seguimiento o toxicológico).
 * Se genera al realizarse el servicio con el precio por defecto del centro; se paga por depósito
 * (con comprobante) o en efectivo, y cada pago crea su ingreso en Finanzas con recibo.
 *
 * @property int $id
 * @property int $resident_id
 * @property string $kind
 * @property string $concept
 * @property string $amount
 * @property string $status
 * @property CarbonImmutable $charged_at
 * @property int|null $clinical_session_id
 * @property int|null $toxicology_test_id
 * @property int|null $financial_movement_id
 * @property string|null $payment_method
 * @property string|null $payment_reference
 * @property CarbonImmutable|null $paid_at
 * @property string|null $waive_reason
 */
class ResidentCharge extends Model
{
    use BelongsToOrganization;

    public const KINDS = [
        'valoracion_medica' => 'Valoración médica',
        'consulta_medica' => 'Consulta médica de seguimiento',
        'toxicologico' => 'Examen toxicológico',
    ];

    public const STATUSES = [
        'pendiente' => 'Por pagar',
        'pagado' => 'Pagado',
        'condonado' => 'Condonado',
    ];

    public const METHODS = [
        'deposito' => 'Depósito bancario',
        'efectivo' => 'Efectivo',
    ];

    protected $guarded = ['id', 'organization_id'];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'charged_at' => 'immutable_date',
            'paid_at' => 'immutable_date',
        ];
    }

    /** @return BelongsTo<Resident, $this> */
    public function resident(): BelongsTo
    {
        return $this->belongsTo(Resident::class);
    }

    /** @return BelongsTo<FinancialMovement, $this> */
    public function movement(): BelongsTo
    {
        return $this->belongsTo(FinancialMovement::class, 'financial_movement_id');
    }

    /**
     * Genera el cargo con el precio por defecto del centro; no hace nada si el precio está vacío o en 0.
     *
     * @param  array<string, mixed>  $attributes
     */
    public static function chargeDefault(Resident $resident, string $kind, array $attributes = []): ?self
    {
        $org = current_organization();
        $price = (float) match ($kind) {
            'valoracion_medica' => $org?->price_medical_assessment,
            'consulta_medica' => $org?->price_medical_followup,
            'toxicologico' => $org?->price_toxicology,
            default => 0,
        };

        if ($price <= 0) {
            return null;
        }

        return self::create([
            'resident_id' => $resident->id,
            'kind' => $kind,
            'concept' => (self::KINDS[$kind] ?? $kind).' · '.$resident->folio.' '.$resident->fullName(),
            'amount' => number_format($price, 2, '.', ''),
            'status' => 'pendiente',
            'charged_at' => now()->toDateString(),
            'created_by' => auth()->id(),
            ...$attributes,
        ]);
    }
}
