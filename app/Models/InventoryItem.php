<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Artículo consumible del inventario. La existencia (stock) es la suma de sus lotes
 * y solo cambia con movimientos (App\Support\Inventario\Stock).
 *
 * @property int $id
 * @property int $category_id
 * @property string $name
 * @property string $unit
 * @property string $stock
 * @property string $min_stock
 * @property string|null $location
 * @property string|null $notes
 * @property bool $active
 */
class InventoryItem extends Model
{
    use BelongsToOrganization;

    public const UNITS = [
        'pieza' => 'Pieza',
        'caja' => 'Caja',
        'frasco' => 'Frasco',
        'tableta' => 'Tableta',
        'paquete' => 'Paquete',
        'kg' => 'Kilogramo',
        'litro' => 'Litro',
        'bolsa' => 'Bolsa',
        'lata' => 'Lata',
    ];

    protected $guarded = ['id', 'organization_id', 'stock'];

    protected function casts(): array
    {
        return ['stock' => 'decimal:2', 'min_stock' => 'decimal:2', 'active' => 'boolean'];
    }

    /** @return BelongsTo<InventoryCategory, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(InventoryCategory::class, 'category_id');
    }

    /** @return HasMany<InventoryLot, $this> */
    public function lots(): HasMany
    {
        return $this->hasMany(InventoryLot::class, 'item_id');
    }

    /** @return HasMany<InventoryMovement, $this> */
    public function movements(): HasMany
    {
        return $this->hasMany(InventoryMovement::class, 'item_id');
    }

    /** @param  Builder<self>  $query */
    public function scopeBelowMinimum(Builder $query): void
    {
        $query->where('active', true)->where('min_stock', '>', 0)->whereColumn('stock', '<', 'min_stock');
    }

    public function isBelowMinimum(): bool
    {
        return (float) $this->min_stock > 0 && (float) $this->stock < (float) $this->min_stock;
    }

    /** @return array<string, mixed> */
    public function toListArray(): array
    {
        $nextLot = $this->relationLoaded('lots')
            ? $this->lots->where('quantity', '>', 0)->whereNotNull('expires_on')->sortBy('expires_on')->first()
            : null;

        return [
            'id' => $this->id,
            'name' => $this->name,
            'category_id' => $this->category_id,
            'category' => $this->category?->name,
            'tracks_expiry' => (bool) $this->category?->tracks_expiry,
            'unit' => $this->unit,
            'unit_label' => self::UNITS[$this->unit] ?? $this->unit,
            'stock' => (float) $this->stock,
            'min_stock' => (float) $this->min_stock,
            'below_minimum' => $this->isBelowMinimum(),
            'next_expiry' => $nextLot?->expires_on?->toDateString(),
            'location' => $this->location,
            'notes' => $this->notes,
            'active' => $this->active,
        ];
    }
}
