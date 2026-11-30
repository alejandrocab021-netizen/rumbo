<?php

namespace App\Models;

use App\Enums\Role;
use Illuminate\Database\Eloquent\Relations\Pivot;

/**
 * Pertenencia de un usuario a un centro, con su rol.
 *
 * @property int $id
 * @property int $organization_id
 * @property int $user_id
 * @property Role $role
 * @property bool $active
 */
class Membership extends Pivot
{
    protected $table = 'organization_user';

    public $incrementing = true;

    protected function casts(): array
    {
        return [
            'role' => Role::class,
            'active' => 'boolean',
        ];
    }
}
