<?php

namespace App\Http\Controllers\Personal;

use App\Enums\Permission;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\Membership;
use App\Models\StaffMember;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Cuentas de acceso del centro: rol de cada miembro y si su acceso está activo.
 * Funciona aunque el módulo Personal esté desactivado.
 */
class AccountController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize(Permission::UsersManage->value);

        $org = current_organization();
        $staff = StaffMember::query()->whereNotNull('user_id')->pluck('id', 'user_id');

        $accounts = Membership::query()
            ->where('organization_id', $org->id)
            ->join('users', 'users.id', '=', 'organization_user.user_id')
            ->orderByDesc('organization_user.active')
            ->orderBy('users.name')
            ->get([
                'organization_user.id', 'organization_user.user_id', 'organization_user.role', 'organization_user.active',
                'users.name', 'users.email', 'users.two_factor_confirmed_at',
            ])
            ->map(fn (Membership $m) => [
                'id' => $m->id,
                'name' => $m->getAttribute('name'),
                'email' => $m->getAttribute('email'),
                'role' => $m->role->value,
                'role_label' => $m->role->label(),
                'active' => $m->active,
                'two_factor' => $m->getAttribute('two_factor_confirmed_at') !== null,
                'is_self' => (int) $m->user_id === $request->user()->id,
                'staff_member_id' => $staff[$m->user_id] ?? null,
            ])
            ->values();

        return Inertia::render('personal/cuentas', [
            'accounts' => $accounts,
            'roles' => Role::options(),
            'personalActive' => $org->hasModule('personal'),
        ]);
    }

    public function update(Request $request, int $membership): RedirectResponse
    {
        Gate::authorize(Permission::UsersManage->value);

        $m = $this->find($membership);

        $data = $request->validate([
            'role' => ['required', Rule::enum(Role::class)],
        ], [], ['role' => 'rol']);

        $role = Role::from($data['role']);
        $previous = $m->role;

        if ($previous === $role) {
            return back();
        }

        if ((int) $m->user_id === $request->user()->id && $role !== Role::Admin) {
            throw ValidationException::withMessages(['role' => 'No puedes quitarte a ti mismo el rol de Administración.']);
        }

        if ($previous === Role::Admin && $m->active) {
            $this->ensureAnotherAdmin($m);
        }

        $m->role = $role;
        $m->save();

        $user = User::find($m->user_id);
        Audit::log('updated', $user, "cambió el rol de {$user?->name} de {$previous->label()} a {$role->label()}", [
            'anterior' => $previous->value,
            'nuevo' => $role->value,
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => "Rol actualizado a {$role->label()}."]);

        return back();
    }

    public function deactivate(Request $request, int $membership): RedirectResponse
    {
        Gate::authorize(Permission::UsersManage->value);

        $m = $this->find($membership);

        if ((int) $m->user_id === $request->user()->id) {
            throw ValidationException::withMessages(['active' => 'No puedes desactivar tu propio acceso.']);
        }

        if ($m->role === Role::Admin && $m->active) {
            $this->ensureAnotherAdmin($m);
        }

        return $this->setActive($m, false);
    }

    public function reactivate(int $membership): RedirectResponse
    {
        Gate::authorize(Permission::UsersManage->value);

        return $this->setActive($this->find($membership), true);
    }

    private function setActive(Membership $m, bool $active): RedirectResponse
    {
        if ($m->active !== $active) {
            $m->active = $active;
            $m->save();

            $user = User::find($m->user_id);
            Audit::log('updated', $user, ($active ? 'reactivó' : 'desactivó')." el acceso al sistema de {$user?->name}");
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => $active ? 'Acceso reactivado.' : 'Acceso desactivado.']);

        return back();
    }

    private function find(int $id): Membership
    {
        return Membership::query()
            ->where('organization_id', current_organization()->id)
            ->findOrFail($id);
    }

    /** Evita dejar al centro sin ninguna cuenta de Administración activa. */
    private function ensureAnotherAdmin(Membership $m): void
    {
        $others = Membership::query()
            ->where('organization_id', $m->organization_id)
            ->where('id', '!=', $m->id)
            ->where('role', Role::Admin->value)
            ->where('active', true)
            ->exists();

        if (! $others) {
            throw ValidationException::withMessages(['role' => 'El centro debe conservar al menos una cuenta de Administración activa.']);
        }
    }
}
