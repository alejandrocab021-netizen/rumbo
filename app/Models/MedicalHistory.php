<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Historia médica del residente (una por residente). La captura y actualiza el médico asignado;
 * la ve el personal clínico asignado. Todos los textos van cifrados.
 *
 * @property int $id
 * @property int $resident_id
 * @property string|null $blood_type
 * @property string|null $allergies
 * @property string|null $chronic_conditions
 * @property string|null $current_medications
 * @property string|null $surgical_history
 * @property string|null $psychiatric_history
 * @property string|null $family_history
 * @property string|null $substance_history
 * @property string|null $notes
 * @property int|null $updated_by
 */
class MedicalHistory extends Model
{
    use BelongsToOrganization;

    public const BLOOD_TYPES = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];

    /** Campos de texto libre, con su etiqueta, en el orden de captura. */
    public const TEXT_FIELDS = [
        'allergies' => 'Alergias',
        'chronic_conditions' => 'Enfermedades crónicas',
        'current_medications' => 'Medicamentos que tomaba al ingresar',
        'surgical_history' => 'Antecedentes quirúrgicos y hospitalizaciones',
        'psychiatric_history' => 'Antecedentes psiquiátricos',
        'family_history' => 'Antecedentes heredofamiliares',
        'substance_history' => 'Historia de consumo',
        'notes' => 'Otras observaciones',
    ];

    protected $guarded = ['id', 'organization_id'];

    protected function casts(): array
    {
        return array_fill_keys(array_keys(self::TEXT_FIELDS), 'encrypted');
    }

    /** @return BelongsTo<Resident, $this> */
    public function resident(): BelongsTo
    {
        return $this->belongsTo(Resident::class);
    }

    /** @return BelongsTo<User, $this> */
    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
