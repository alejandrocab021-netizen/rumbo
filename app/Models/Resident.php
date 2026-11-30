<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Residente (paciente) de un centro. Modelo compartido: el módulo de Residentes
 * lo amplía; Finanzas y Privacidad lo referencian.
 *
 * @property int $id
 * @property string $folio
 * @property string $first_name
 * @property string $last_name
 * @property string $status
 */
class Resident extends Model
{
    use BelongsToOrganization, HasFactory;

    public const STATUSES = [
        'valoracion' => 'En valoración',
        'tratamiento' => 'En tratamiento',
        'egresado' => 'Egresado',
        'baja' => 'Baja',
    ];

    protected $guarded = ['id', 'organization_id'];

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'admission_date' => 'date',
            'discharge_date' => 'date',
            'address' => 'encrypted',
        ];
    }

    public function fullName(): string
    {
        return trim($this->first_name.' '.$this->last_name);
    }

    /** Nombre corto para listados: "Luis A." */
    public function shortName(): string
    {
        return trim($this->first_name.' '.mb_substr($this->last_name, 0, 1).'.');
    }

    public function isActive(): bool
    {
        return in_array($this->status, ['valoracion', 'tratamiento'], true);
    }

    /** @param \Illuminate\Database\Eloquent\Builder<self> $query */
    public function scopeActive($query): void
    {
        $query->whereIn('status', ['valoracion', 'tratamiento']);
    }

    /** @return HasMany<Consent, $this> */
    public function consents(): HasMany
    {
        return $this->hasMany(Consent::class);
    }
}
