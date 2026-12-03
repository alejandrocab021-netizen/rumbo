<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Database\Factories\BedFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Cama de un área. Está ocupada si un residente activo (valoración / tratamiento) la tiene asignada.
 *
 * @property int $id
 * @property int $residence_area_id
 * @property string $label
 * @property bool $active
 */
class Bed extends Model
{
    /** @use HasFactory<BedFactory> */
    use BelongsToOrganization, HasFactory;

    protected $guarded = ['id', 'organization_id'];

    protected function casts(): array
    {
        return ['active' => 'boolean'];
    }

    /** @return BelongsTo<ResidenceArea, $this> */
    public function area(): BelongsTo
    {
        return $this->belongsTo(ResidenceArea::class, 'residence_area_id');
    }

    /** @return HasOne<Resident, $this> */
    public function occupant(): HasOne
    {
        return $this->hasOne(Resident::class)->whereIn('status', ['valoracion', 'tratamiento']);
    }

    /**
     * Camas activas sin residente activo.
     *
     * @param  Builder<self>  $query
     */
    public function scopeFree(Builder $query): void
    {
        $query->where('active', true)->whereDoesntHave('occupant');
    }

    public function displayName(): string
    {
        return ($this->area->name ?? 'Sin área').' · cama '.$this->label;
    }
}
