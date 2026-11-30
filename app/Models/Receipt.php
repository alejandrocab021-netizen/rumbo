<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * Recibo simple de donativo (no fiscal). Folio consecutivo por centro.
 * Nunca se borra: se cancela con motivo, quién y cuándo.
 *
 * @property int $id
 * @property int $folio
 * @property Carbon $date
 * @property string $received_from
 * @property string $amount
 * @property string $amount_words
 * @property string $concept
 * @property string|null $legend
 * @property Carbon|null $cancelled_at
 * @property string|null $cancel_reason
 */
class Receipt extends Model
{
    use BelongsToOrganization;

    protected $guarded = ['id', 'organization_id'];

    protected function casts(): array
    {
        return [
            'folio' => 'integer',
            'amount' => 'decimal:2',
            'date' => 'date',
            'cancelled_at' => 'datetime',
        ];
    }

    public static function formatFolio(int $folio): string
    {
        return str_pad((string) $folio, 4, '0', STR_PAD_LEFT);
    }

    public function formattedFolio(): string
    {
        return self::formatFolio($this->folio);
    }

    public function isCancelled(): bool
    {
        return $this->cancelled_at !== null;
    }

    /** @return HasOne<FinancialMovement, $this> */
    public function movement(): HasOne
    {
        return $this->hasOne(FinancialMovement::class);
    }

    /** @return BelongsTo<User, $this> */
    public function issuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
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
            'folio' => $this->formattedFolio(),
            'date' => $this->date->toDateString(),
            'received_from' => $this->received_from,
            'amount' => (float) $this->amount,
            'amount_words' => $this->amount_words,
            'concept' => $this->concept,
            'legend' => $this->legend,
            'cancelled' => $this->isCancelled(),
            'cancelled_at' => $this->cancelled_at?->toIso8601String(),
            'cancelled_by' => $this->canceller?->name,
            'cancel_reason' => $this->cancel_reason,
        ];
    }
}
