<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Database\Factories\TreatmentPlanItemFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Elemento del plan de tratamiento de un residente.
 *
 * @property int $id
 * @property int $resident_id
 * @property string $therapy_type
 * @property int|null $responsible_id
 * @property string $frequency
 * @property string $status
 */
class TreatmentPlanItem extends Model
{
    /** @use HasFactory<TreatmentPlanItemFactory> */
    use BelongsToOrganization, HasFactory;

    public const TYPES = [
        'individual' => 'Terapia individual',
        'grupal' => 'Terapia grupal',
        'familiar' => 'Terapia familiar',
        'farmacoterapia' => 'Farmacoterapia',
        'ocupacional' => 'Terapia ocupacional',
        'desintoxicacion' => 'Desintoxicación supervisada',
        'otra' => 'Otra',
    ];

    public const STATUSES = [
        'activa' => 'Activa',
        'pausada' => 'Pausada',
        'concluida' => 'Concluida',
    ];

    protected $guarded = ['id', 'organization_id'];

    /** @return BelongsTo<Resident, $this> */
    public function resident(): BelongsTo
    {
        return $this->belongsTo(Resident::class);
    }

    /** @return BelongsTo<User, $this> */
    public function responsible(): BelongsTo
    {
        return $this->belongsTo(User::class, 'responsible_id');
    }
}
