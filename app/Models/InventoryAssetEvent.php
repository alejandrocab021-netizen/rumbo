<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Historial de un activo: cada cambio de estado o de responsable (asignación, préstamo,
 * devolución, reparación, baja).
 *
 * @property int $id
 * @property int $asset_id
 * @property string $status
 * @property int|null $responsible_id
 * @property int|null $user_id
 * @property CarbonImmutable $date
 * @property string|null $notes
 */
class InventoryAssetEvent extends Model
{
    use BelongsToOrganization;

    protected $guarded = ['id', 'organization_id'];

    protected function casts(): array
    {
        return ['date' => 'immutable_date'];
    }

    /** @return BelongsTo<StaffMember, $this> */
    public function responsible(): BelongsTo
    {
        return $this->belongsTo(StaffMember::class, 'responsible_id');
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return array<string, mixed> */
    public function toListArray(): array
    {
        return [
            'id' => $this->id,
            'status' => $this->status,
            'status_label' => InventoryAsset::STATUSES[$this->status] ?? $this->status,
            'responsible' => $this->responsible?->name,
            'user' => $this->user?->name,
            'date' => $this->date->toDateString(),
            'notes' => $this->notes,
        ];
    }
}
