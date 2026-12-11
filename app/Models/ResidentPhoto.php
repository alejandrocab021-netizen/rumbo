<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Fotografía privada del expediente: de ingreso (rostro, perfiles, cuerpo completo, señas)
 * o de un requisito entregado (INE frente y reverso...). Disco local, nunca público.
 *
 * @property int $id
 * @property int $resident_id
 * @property string $kind
 * @property string $slot
 * @property int|null $resident_requirement_id
 * @property string $path
 * @property string|null $description
 * @property int|null $uploaded_by
 */
class ResidentPhoto extends Model
{
    use BelongsToOrganization;

    /** Fotografías de ingreso. Solo la de rostro es obligatoria (y es la foto del expediente). */
    public const SLOTS = [
        'rostro' => 'Rostro de frente',
        'perfil_izquierdo' => 'Perfil izquierdo',
        'perfil_derecho' => 'Perfil derecho',
        'cuerpo_frente' => 'Cuerpo completo de frente',
        'cuerpo_espalda' => 'Cuerpo completo de espalda',
        'senas' => 'Señas particulares (tatuajes, cicatrices)',
    ];

    /** Espacios que admiten varias fotos. */
    public const MULTIPLE_SLOTS = ['senas'];

    protected $guarded = ['id', 'organization_id'];

    /** @return BelongsTo<Resident, $this> */
    public function resident(): BelongsTo
    {
        return $this->belongsTo(Resident::class);
    }

    public function label(): string
    {
        return self::SLOTS[$this->slot] ?? 'Foto '.$this->slot;
    }
}
