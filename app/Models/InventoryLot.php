<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Lote de un artículo consumible: cantidad restante y caducidad (si la categoría la controla).
 *
 * @property int $id
 * @property int $item_id
 * @property string|null $lot_code
 * @property CarbonImmutable|null $expires_on
 * @property CarbonImmutable $received_on
 * @property string $quantity
 */
class InventoryLot extends Model
{
    use BelongsToOrganization;

    /** Días antes de la caducidad en que un lote se marca "por caducar". */
    public const EXPIRY_WARNING_DAYS = 30;

    protected $guarded = ['id', 'organization_id'];

    protected function casts(): array
    {
        return ['expires_on' => 'immutable_date', 'received_on' => 'immutable_date', 'quantity' => 'decimal:2'];
    }

    /** @return BelongsTo<InventoryItem, $this> */
    public function item(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class, 'item_id');
    }

    /**
     * Lotes con existencia que caducan dentro del aviso (incluye los ya caducados).
     *
     * @param  Builder<self>  $query
     */
    public function scopeExpiringSoon(Builder $query): void
    {
        $query->where('quantity', '>', 0)
            ->whereNotNull('expires_on')
            ->whereDate('expires_on', '<=', now()->addDays(self::EXPIRY_WARNING_DAYS)->toDateString())
            ->whereHas('item', fn ($q) => $q->where('active', true));
    }

    public function expiryStatus(): ?string
    {
        if (! $this->expires_on) {
            return null;
        }
        $today = now()->toDateString();
        if ($this->expires_on->toDateString() < $today) {
            return 'caducado';
        }

        return $this->expires_on->toDateString() <= now()->addDays(self::EXPIRY_WARNING_DAYS)->toDateString()
            ? 'por_caducar' : 'vigente';
    }

    /** @return array<string, mixed> */
    public function toListArray(): array
    {
        return [
            'id' => $this->id,
            'lot_code' => $this->lot_code,
            'expires_on' => $this->expires_on?->toDateString(),
            'expiry_status' => $this->expiryStatus(),
            'received_on' => $this->received_on->toDateString(),
            'quantity' => (float) $this->quantity,
        ];
    }
}
