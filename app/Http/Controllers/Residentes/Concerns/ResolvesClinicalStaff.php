<?php

namespace App\Http\Controllers\Residentes\Concerns;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Support\Collection;

/** Personal clínico del centro activo (para selects y validación con Rule::in). */
trait ResolvesClinicalStaff
{
    /**
     * @param  list<Role>  $roles
     * @return Collection<int, User>
     */
    protected function staff(array $roles = [Role::Terapeuta, Role::Medico]): Collection
    {
        return current_organization()->users()
            ->wherePivotIn('role', array_map(fn (Role $r) => $r->value, $roles))
            ->wherePivot('active', true)
            ->orderBy('name')
            ->get(['users.id', 'users.name']);
    }

    /**
     * @param  list<Role>  $roles
     * @return list<array{value: int, label: string, role: string}>
     */
    protected function staffOptions(array $roles = [Role::Terapeuta, Role::Medico]): array
    {
        return $this->staff($roles)->map(fn (User $u) => [
            'value' => $u->id,
            'label' => $u->name,
            'role' => Role::from((string) ($u->pivot->role instanceof Role ? $u->pivot->role->value : $u->pivot->role))->label(),
        ])->values()->all();
    }

    /** @param  array<string, string>  $map
     * @return list<array{value: string, label: string}> */
    protected function options(array $map): array
    {
        return collect($map)->map(fn (string $label, string $value) => ['value' => $value, 'label' => $label])->values()->all();
    }
}
