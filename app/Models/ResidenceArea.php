<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Database\Factories\ResidenceAreaFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Área de la residencia (Área de hombres, Área de mujeres, Valoración y desintoxicación).
 *
 * @property int $id
 * @property string $name
 * @property int $sort_order
 */
class ResidenceArea extends Model
{
    /** @use HasFactory<ResidenceAreaFactory> */
    use BelongsToOrganization, HasFactory;

    protected $guarded = ['id', 'organization_id'];

    /** @return HasMany<Bed, $this> */
    public function beds(): HasMany
    {
        return $this->hasMany(Bed::class);
    }
}
