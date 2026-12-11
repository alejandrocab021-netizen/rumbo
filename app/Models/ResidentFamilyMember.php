<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Familiar designado de un residente (de 0 a 3).
 *
 * @property int $id
 * @property int $resident_id
 * @property string $name
 * @property string|null $relationship
 * @property string|null $phone
 * @property int $sort_order
 */
class ResidentFamilyMember extends Model
{
    use BelongsToOrganization;

    public const MAX = 3;

    protected $guarded = ['id', 'organization_id'];

    /** @return BelongsTo<Resident, $this> */
    public function resident(): BelongsTo
    {
        return $this->belongsTo(Resident::class);
    }

    /** @return array{name: string, relationship: string|null, phone: string|null} */
    public function toListArray(): array
    {
        return ['name' => $this->name, 'relationship' => $this->relationship, 'phone' => $this->phone];
    }
}
