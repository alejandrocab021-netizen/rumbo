<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Bien del patrimonio del centro (inventario simple).
 *
 * @property int $id
 * @property string $name
 * @property string $category
 * @property string $value
 * @property Carbon|null $acquired_on
 * @property string|null $location
 * @property string $condition
 * @property string|null $notes
 */
class Asset extends Model
{
    use BelongsToOrganization;

    public const CATEGORIES = [
        'inmueble' => 'Inmueble',
        'vehiculo' => 'Vehículo',
        'mobiliario' => 'Mobiliario',
        'equipo_computo' => 'Equipo de cómputo',
        'equipo_medico' => 'Equipo médico',
        'cocina' => 'Cocina',
        'otro' => 'Otro',
    ];

    public const CONDITIONS = [
        'bueno' => 'Bueno',
        'regular' => 'Regular',
        'malo' => 'Malo',
        'baja' => 'Dado de baja',
    ];

    protected $guarded = ['id', 'organization_id'];

    protected function casts(): array
    {
        return ['value' => 'decimal:2', 'acquired_on' => 'date'];
    }

    /** @return array<string, mixed> */
    public function toListArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'category' => $this->category,
            'category_label' => self::CATEGORIES[$this->category] ?? $this->category,
            'value' => (float) $this->value,
            'acquired_on' => $this->acquired_on?->toDateString(),
            'location' => $this->location,
            'condition' => $this->condition,
            'condition_label' => self::CONDITIONS[$this->condition] ?? $this->condition,
            'notes' => $this->notes,
        ];
    }
}
