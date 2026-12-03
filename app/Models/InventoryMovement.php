<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Entrada o salida de un artículo consumible. Una salida que toma de varios lotes
 * se guarda como un movimiento por lote. No se editan ni borran: se corrige con un ajuste.
 *
 * @property int $id
 * @property int $item_id
 * @property int|null $lot_id
 * @property string $type
 * @property string $reason
 * @property string $quantity
 * @property CarbonImmutable $date
 * @property int|null $user_id
 * @property string|null $notes
 * @property int|null $prescription_id
 */
class InventoryMovement extends Model
{
    use BelongsToOrganization;

    public const ENTRY_REASONS = [
        'compra' => 'Compra',
        'donativo' => 'Donativo',
        'ajuste' => 'Ajuste de inventario',
    ];

    public const EXIT_REASONS = [
        'consumo' => 'Consumo / uso',
        'merma' => 'Merma o daño',
        'caducado' => 'Caducado',
        'ajuste' => 'Ajuste de inventario',
    ];

    protected $guarded = ['id', 'organization_id'];

    protected function casts(): array
    {
        return ['date' => 'immutable_date', 'quantity' => 'decimal:2'];
    }

    /** @return BelongsTo<InventoryItem, $this> */
    public function item(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class, 'item_id');
    }

    /** @return BelongsTo<InventoryLot, $this> */
    public function lot(): BelongsTo
    {
        return $this->belongsTo(InventoryLot::class, 'lot_id');
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return array<string, mixed> */
    public function toListArray(): array
    {
        $reasons = $this->type === 'entrada' ? self::ENTRY_REASONS : self::EXIT_REASONS;

        return [
            'id' => $this->id,
            'type' => $this->type,
            'reason' => $this->reason,
            'reason_label' => $reasons[$this->reason] ?? $this->reason,
            'quantity' => (float) $this->quantity,
            'date' => $this->date->toDateString(),
            'lot_code' => $this->lot?->lot_code,
            'expires_on' => $this->lot?->expires_on?->toDateString(),
            'user' => $this->user?->name,
            'notes' => $this->notes,
        ];
    }
}
