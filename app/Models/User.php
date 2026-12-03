<?php

namespace App\Models;

use App\Enums\Permission;
use App\Enums\Role;
use App\Support\Tenancy\CurrentOrganization;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;

/**
 * @property int $id
 * @property-read Membership $pivot
 * @property string $name
 * @property string $email
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property bool $is_superadmin
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail, PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_confirmed_at' => 'datetime',
            'is_superadmin' => 'boolean',
        ];
    }

    /** @return BelongsToMany<Organization, $this, Membership> */
    public function organizations(): BelongsToMany
    {
        return $this->belongsToMany(Organization::class)
            ->using(Membership::class)
            ->withPivot(['id', 'role', 'active'])
            ->withTimestamps();
    }

    /** Pertenencia activa al centro dado (o al centro activo). */
    public function membershipIn(?Organization $organization = null): ?Membership
    {
        $organization ??= app(CurrentOrganization::class)->get();

        if (! $organization) {
            return null;
        }

        /** @var Organization|null $org */
        $org = $this->organizations()
            ->where('organizations.id', $organization->id)
            ->wherePivot('active', true)
            ->first();

        /** @var Membership|null */
        return $org?->getRelation('pivot');
    }

    /** Rol en el centro activo (cacheado por petición). */
    public function role(): ?Role
    {
        $orgId = app(CurrentOrganization::class)->id();
        $key = 'role_'.$orgId;

        if (! array_key_exists($key, $this->roleCache)) {
            $this->roleCache[$key] = $this->membershipIn()?->role;
        }

        return $this->roleCache[$key];
    }

    /** @var array<string, Role|null> */
    protected array $roleCache = [];

    public function hasRole(Role ...$roles): bool
    {
        return in_array($this->role(), $roles, true);
    }

    public function hasPermission(Permission|string $permission): bool
    {
        if ($this->is_superadmin) {
            return true;
        }

        $permission = $permission instanceof Permission ? $permission : Permission::from($permission);

        return (bool) $this->role()?->can($permission);
    }

    /** @return list<string> */
    public function permissionList(): array
    {
        if ($this->is_superadmin) {
            return array_map(fn (Permission $p) => $p->value, Permission::cases());
        }

        return array_map(fn (Permission $p) => $p->value, $this->role()?->permissions() ?? []);
    }
}
