<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Requisito de ingreso de un residente: si lo entregó, cuándo, quién lo recibió y sus fotos.
 *
 * @property int $id
 * @property int $resident_id
 * @property int $admission_requirement_id
 * @property string $name
 * @property string $status
 * @property CarbonImmutable|null $delivered_at
 * @property int|null $received_by
 * @property string|null $notes
 */
class ResidentRequirement extends Model
{
    use BelongsToOrganization;

    public const STATUSES = [
        'entregado' => 'Entregado',
        'pendiente' => 'Pendiente',
        'no_aplica' => 'No aplica',
    ];

    protected $guarded = ['id', 'organization_id'];

    protected function casts(): array
    {
        return ['delivered_at' => 'immutable_date'];
    }

    /** @return BelongsTo<Resident, $this> */
    public function resident(): BelongsTo
    {
        return $this->belongsTo(Resident::class);
    }

    /** @return BelongsTo<AdmissionRequirement, $this> */
    public function requirement(): BelongsTo
    {
        return $this->belongsTo(AdmissionRequirement::class, 'admission_requirement_id');
    }

    /** @return BelongsTo<User, $this> */
    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    /** @return HasMany<ResidentPhoto, $this> */
    public function photos(): HasMany
    {
        return $this->hasMany(ResidentPhoto::class)->orderBy('slot');
    }
}
