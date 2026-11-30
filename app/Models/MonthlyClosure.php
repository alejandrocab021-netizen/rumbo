<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Cierre mensual de finanzas. Al cerrar se genera un PDF y se guarda su hash SHA-256;
 * el Comité de Vigilancia lo firma después (si el módulo "comite" está activo).
 *
 * @property int $id
 * @property int $year
 * @property int $month
 * @property string $total_income
 * @property string $total_expense
 * @property array<string, float>|null $totals_by_category
 * @property int $movements_count
 * @property string|null $pdf_path
 * @property string $pdf_hash
 * @property Carbon $closed_at
 * @property int|null $signed_by
 * @property Carbon|null $signed_at
 * @property string|null $signed_ip
 * @property string|null $signed_hash
 */
class MonthlyClosure extends Model
{
    use BelongsToOrganization;

    public const MONTHS = [
        1 => 'enero', 2 => 'febrero', 3 => 'marzo', 4 => 'abril', 5 => 'mayo', 6 => 'junio',
        7 => 'julio', 8 => 'agosto', 9 => 'septiembre', 10 => 'octubre', 11 => 'noviembre', 12 => 'diciembre',
    ];

    protected $guarded = ['id', 'organization_id'];

    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'month' => 'integer',
            'total_income' => 'decimal:2',
            'total_expense' => 'decimal:2',
            'totals_by_category' => 'array',
            'movements_count' => 'integer',
            'closed_at' => 'datetime',
            'signed_at' => 'datetime',
        ];
    }

    public static function isClosed(int $year, int $month): bool
    {
        return self::where('year', $year)->where('month', $month)->exists();
    }

    public static function isDateClosed(CarbonInterface|string $date): bool
    {
        $date = $date instanceof CarbonInterface ? $date : Carbon::parse($date);

        return self::isClosed($date->year, $date->month);
    }

    public static function monthName(int $month): string
    {
        return self::MONTHS[$month] ?? (string) $month;
    }

    public static function monthLabel(int $year, int $month): string
    {
        return ucfirst(self::monthName($month)).' '.$year;
    }

    public function label(): string
    {
        return self::monthLabel($this->year, $this->month);
    }

    public function isSigned(): bool
    {
        return $this->signed_at !== null;
    }

    /** Pendiente de firma: solo si el centro usa el módulo del Comité. */
    public function awaitingSignature(): bool
    {
        return ! $this->isSigned() && (bool) current_organization()?->hasModule('comite');
    }

    /** @return BelongsTo<User, $this> */
    public function closer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }

    /** @return BelongsTo<User, $this> */
    public function signer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'signed_by');
    }

    /** @return array<string, mixed> */
    public function toListArray(): array
    {
        return [
            'id' => $this->id,
            'year' => $this->year,
            'month' => $this->month,
            'label' => $this->label(),
            'total_income' => (float) $this->total_income,
            'total_expense' => (float) $this->total_expense,
            'movements_count' => $this->movements_count,
            'pdf_hash' => $this->pdf_hash,
            'closed_at' => $this->closed_at->toIso8601String(),
            'closed_by' => $this->closer?->name,
            'signed' => $this->isSigned(),
            'signed_at' => $this->signed_at?->toIso8601String(),
            'signed_by' => $this->signer?->name,
            'signed_ip' => $this->signed_ip,
            'awaiting_signature' => $this->awaitingSignature(),
        ];
    }
}
