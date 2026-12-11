<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Movimiento financiero (ingreso o egreso) del centro. No se borra: se cancela con motivo
 * mientras su mes siga abierto.
 *
 * @property int $id
 * @property string $type
 * @property string $amount
 * @property Carbon $date
 * @property string $category
 * @property string $concept
 * @property string|null $party
 * @property int|null $resident_id
 * @property string $voucher_type
 * @property string|null $attachment_path
 * @property string|null $attachment_name
 * @property int|null $receipt_id
 * @property Carbon|null $cancelled_at
 * @property string|null $cancel_reason
 */
class FinancialMovement extends Model
{
    use BelongsToOrganization;

    public const TYPES = ['ingreso' => 'Ingreso', 'egreso' => 'Egreso'];

    public const INCOME_CATEGORIES = [
        'donativos' => 'Donativos',
        'cuotas' => 'Cuotas de recuperación',
        'aportaciones' => 'Aportaciones',
        'convenios' => 'Convenios',
        'servicios_medicos' => 'Consultas y exámenes médicos',
        'otros_ingresos' => 'Otros ingresos',
    ];

    public const EXPENSE_CATEGORIES = [
        'alimentos' => 'Alimentos',
        'medicamentos' => 'Medicamentos',
        'servicios' => 'Servicios',
        'nomina' => 'Nómina',
        'mantenimiento' => 'Mantenimiento',
        'otros_egresos' => 'Otros egresos',
    ];

    public const VOUCHERS = [
        'recibo' => 'Recibo',
        'factura' => 'Factura',
        'nota' => 'Nota de compra',
        'recibo_nomina' => 'Recibo de nómina',
        'sin_comprobante' => 'Sin comprobante',
    ];

    protected $guarded = ['id', 'organization_id'];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'date' => 'date',
            'cancelled_at' => 'datetime',
        ];
    }

    /** @return array<string, string> */
    public static function categoriesFor(string $type): array
    {
        return $type === 'egreso' ? self::EXPENSE_CATEGORIES : self::INCOME_CATEGORIES;
    }

    public static function categoryLabel(string $category): string
    {
        return self::INCOME_CATEGORIES[$category] ?? self::EXPENSE_CATEGORIES[$category] ?? $category;
    }

    public function isIncome(): bool
    {
        return $this->type === 'ingreso';
    }

    public function isCancelled(): bool
    {
        return $this->cancelled_at !== null;
    }

    /** @param Builder<self> $query */
    public function scopeActive(Builder $query): void
    {
        $query->whereNull('cancelled_at');
    }

    /** @param Builder<self> $query */
    public function scopeInMonth(Builder $query, int $year, int $month): void
    {
        $start = Carbon::create($year, $month, 1)->startOfDay();
        $query->whereBetween('date', [$start->toDateString(), $start->copy()->endOfMonth()->toDateString()]);
    }

    /** @return BelongsTo<Resident, $this> */
    public function resident(): BelongsTo
    {
        return $this->belongsTo(Resident::class);
    }

    /** @return BelongsTo<Receipt, $this> */
    public function receipt(): BelongsTo
    {
        return $this->belongsTo(Receipt::class);
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** @return BelongsTo<User, $this> */
    public function canceller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    /** @return array<string, mixed> */
    public function toListArray(): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type,
            'amount' => (float) $this->amount,
            'date' => $this->date->toDateString(),
            'category' => $this->category,
            'category_label' => self::categoryLabel($this->category),
            'concept' => $this->concept,
            'party' => $this->party,
            'resident' => $this->resident ? ['id' => $this->resident->id, 'folio' => $this->resident->folio, 'name' => $this->resident->shortName()] : null,
            'voucher_type' => $this->voucher_type,
            'voucher_label' => self::VOUCHERS[$this->voucher_type] ?? $this->voucher_type,
            'has_attachment' => $this->attachment_path !== null,
            'receipt' => $this->receipt ? [
                'id' => $this->receipt->id,
                'folio' => $this->receipt->formattedFolio(),
                'cancelled' => $this->receipt->isCancelled(),
            ] : null,
            'cancelled' => $this->isCancelled(),
            'cancel_reason' => $this->cancel_reason,
        ];
    }
}
