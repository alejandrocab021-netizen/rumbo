<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Categoría del inventario, editable por cada centro.
 * Consumible: lleva existencias por lote (medicamentos, alimentos). Activo: piezas individuales (herramientas).
 *
 * @property int $id
 * @property string $name
 * @property string $kind
 * @property bool $tracks_expiry
 * @property bool $active
 */
class InventoryCategory extends Model
{
    use BelongsToOrganization;

    public const KINDS = [
        'consumible' => 'Consumible (existencias)',
        'activo' => 'Activo (piezas individuales)',
    ];

    /** Categorías con las que arranca cada centro; luego las puede editar. */
    public const DEFAULTS = [
        ['name' => 'Medicamentos', 'kind' => 'consumible', 'tracks_expiry' => true],
        ['name' => 'Alimentos', 'kind' => 'consumible', 'tracks_expiry' => true],
        ['name' => 'Limpieza e higiene', 'kind' => 'consumible', 'tracks_expiry' => false],
        ['name' => 'Papelería', 'kind' => 'consumible', 'tracks_expiry' => false],
        ['name' => 'Herramientas', 'kind' => 'activo', 'tracks_expiry' => false],
        ['name' => 'Mobiliario', 'kind' => 'activo', 'tracks_expiry' => false],
        ['name' => 'Equipo de cómputo', 'kind' => 'activo', 'tracks_expiry' => false],
        ['name' => 'Equipo médico', 'kind' => 'activo', 'tracks_expiry' => false],
    ];

    protected $guarded = ['id', 'organization_id'];

    protected function casts(): array
    {
        return ['tracks_expiry' => 'boolean', 'active' => 'boolean'];
    }

    /** Crea las categorías iniciales si el centro activo aún no tiene ninguna. */
    public static function ensureDefaults(): void
    {
        if (self::query()->exists()) {
            return;
        }
        foreach (self::DEFAULTS as $row) {
            self::create($row);
        }
    }

    /** @return HasMany<InventoryItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(InventoryItem::class, 'category_id');
    }

    /** @return HasMany<InventoryAsset, $this> */
    public function assets(): HasMany
    {
        return $this->hasMany(InventoryAsset::class, 'category_id');
    }

    /** @return array<string, mixed> */
    public function toListArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'kind' => $this->kind,
            'kind_label' => self::KINDS[$this->kind] ?? $this->kind,
            'tracks_expiry' => $this->tracks_expiry,
            'active' => $this->active,
        ];
    }
}
