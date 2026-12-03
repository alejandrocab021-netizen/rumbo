<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Activo del inventario (herramienta, mobiliario, equipo): pieza individual con folio,
 * responsable (personal del centro), estado e historial. Independiente del Patrimonio de Finanzas.
 *
 * @property int $id
 * @property int $category_id
 * @property string $folio
 * @property string $name
 * @property string|null $serial
 * @property string $value
 * @property CarbonImmutable|null $acquired_on
 * @property string|null $location
 * @property string $status
 * @property string $condition
 * @property int|null $responsible_id
 * @property CarbonImmutable|null $due_on
 * @property string|null $notes
 */
class InventoryAsset extends Model
{
    use BelongsToOrganization;

    public const STATUSES = [
        'disponible' => 'Disponible',
        'en_uso' => 'En uso',
        'prestado' => 'En préstamo',
        'reparacion' => 'En reparación',
        'baja' => 'Dado de baja',
    ];

    /** Estados que requieren un responsable. */
    public const NEEDS_RESPONSIBLE = ['en_uso', 'prestado'];

    public const CONDITIONS = [
        'bueno' => 'Bueno',
        'regular' => 'Regular',
        'malo' => 'Malo',
    ];

    protected $guarded = ['id', 'organization_id', 'folio', 'status', 'responsible_id', 'due_on'];

    protected function casts(): array
    {
        return ['value' => 'decimal:2', 'acquired_on' => 'immutable_date', 'due_on' => 'immutable_date'];
    }

    /** @return BelongsTo<InventoryCategory, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(InventoryCategory::class, 'category_id');
    }

    /** @return BelongsTo<StaffMember, $this> */
    public function responsible(): BelongsTo
    {
        return $this->belongsTo(StaffMember::class, 'responsible_id');
    }

    /** @return HasMany<InventoryAssetEvent, $this> */
    public function events(): HasMany
    {
        return $this->hasMany(InventoryAssetEvent::class, 'asset_id');
    }

    public function isOverdue(): bool
    {
        return $this->status === 'prestado' && $this->due_on !== null && $this->due_on->toDateString() < now()->toDateString();
    }

    /** @return array<string, mixed> */
    public function toListArray(): array
    {
        return [
            'id' => $this->id,
            'folio' => $this->folio,
            'name' => $this->name,
            'category_id' => $this->category_id,
            'category' => $this->category?->name,
            'serial' => $this->serial,
            'value' => (float) $this->value,
            'acquired_on' => $this->acquired_on?->toDateString(),
            'location' => $this->location,
            'status' => $this->status,
            'status_label' => self::STATUSES[$this->status] ?? $this->status,
            'condition' => $this->condition,
            'condition_label' => self::CONDITIONS[$this->condition] ?? $this->condition,
            'responsible_id' => $this->responsible_id,
            'responsible' => $this->responsible?->name,
            'due_on' => $this->due_on?->toDateString(),
            'overdue' => $this->isOverdue(),
            'notes' => $this->notes,
        ];
    }
}
