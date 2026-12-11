<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Requisito que se pide al ingresar (acta, CURP, INE...). Catálogo editable por cada centro
 * en Configuración. Los que ya se usaron no se borran: se desactivan.
 *
 * @property int $id
 * @property string $name
 * @property string|null $instructions
 * @property int $photos_required
 * @property bool $required
 * @property bool $active
 * @property int $sort_order
 */
class AdmissionRequirement extends Model
{
    use BelongsToOrganization;

    /** Requisitos con los que arranca cada centro; luego los puede editar. */
    public const DEFAULTS = [
        ['name' => 'Acta de nacimiento', 'instructions' => null, 'photos_required' => 1],
        ['name' => 'CURP', 'instructions' => null, 'photos_required' => 1],
        ['name' => 'INE', 'instructions' => 'Vigente, por ambos lados (frente y reverso).', 'photos_required' => 2],
        ['name' => 'Comprobante de domicilio', 'instructions' => 'No mayor a 3 meses.', 'photos_required' => 1],
    ];

    protected $guarded = ['id', 'organization_id'];

    protected function casts(): array
    {
        return [
            'photos_required' => 'integer',
            'required' => 'boolean',
            'active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /** Crea los requisitos iniciales si el centro activo aún no tiene ninguno. */
    public static function ensureDefaults(): void
    {
        if (self::query()->exists()) {
            return;
        }
        foreach (self::DEFAULTS as $i => $row) {
            self::create($row + ['required' => true, 'active' => true, 'sort_order' => $i + 1]);
        }
    }

    /** @return HasMany<ResidentRequirement, $this> */
    public function residentRequirements(): HasMany
    {
        return $this->hasMany(ResidentRequirement::class);
    }

    /** @return array<string, mixed> */
    public function toListArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'instructions' => $this->instructions,
            'photos_required' => $this->photos_required,
            'required' => $this->required,
            'active' => $this->active,
            'sort_order' => $this->sort_order,
        ];
    }
}
