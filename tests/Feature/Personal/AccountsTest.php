<?php

namespace Tests\Feature\Personal;

use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\Membership;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccountsTest extends TestCase
{
    use RefreshDatabase;

    private function memberOf(Organization $org, Role $role): Membership
    {
        $user = User::factory()->create();
        $org->addMember($user, $role);

        return Membership::where('organization_id', $org->id)->where('user_id', $user->id)->sole();
    }

    public function test_admin_lists_accounts_with_role_and_2fa(): void
    {
        $admin = $this->actingAsMember(Role::Admin);
        $org = current_organization();
        $m = $this->memberOf($org, Role::Terapeuta);
        User::find($m->user_id)->forceFill(['two_factor_confirmed_at' => now()])->save();

        $this->get('/personal/cuentas')->assertOk()->assertInertia(fn ($page) => $page
            ->component('personal/cuentas')
            ->has('accounts', 2)
            ->where('accounts', fn ($accounts) => collect($accounts)->firstWhere('id', $m->id)['two_factor'] === true
                && collect($accounts)->firstWhere('id', $m->id)['role'] === 'terapeuta'
                && collect($accounts)->firstWhere('is_self', true)['email'] === $admin->email));
    }

    public function test_only_admin_manages_accounts(): void
    {
        foreach ([Role::Consejo, Role::Comite, Role::Administrativo, Role::Terapeuta] as $role) {
            $this->actingAsMember($role);
            $m = $this->memberOf(current_organization(), Role::Medico);
            $this->get('/personal/cuentas')->assertForbidden();
            $this->put("/personal/cuentas/{$m->id}", ['role' => 'admin'])->assertForbidden();
            $this->post("/personal/cuentas/{$m->id}/desactivar")->assertForbidden();
        }
    }

    public function test_admin_changes_role_and_toggles_access_with_audit(): void
    {
        $this->actingAsMember(Role::Admin);
        $m = $this->memberOf(current_organization(), Role::Terapeuta);

        $this->put("/personal/cuentas/{$m->id}", ['role' => 'medico'])->assertSessionHasNoErrors();
        $this->assertSame(Role::Medico, $m->fresh()->role);

        $this->put("/personal/cuentas/{$m->id}", ['role' => 'nada'])->assertSessionHasErrors('role');

        $this->post("/personal/cuentas/{$m->id}/desactivar")->assertSessionHasNoErrors();
        $this->assertFalse($m->fresh()->active);

        // Sin acceso activo ya no entra al centro.
        $this->actingAs(User::find($m->user_id))->get('/dashboard')->assertForbidden();

        $this->actingAs(User::find(Membership::where('role', 'admin')->value('user_id')));
        $this->post("/personal/cuentas/{$m->id}/reactivar")->assertSessionHasNoErrors();
        $this->assertTrue($m->fresh()->active);

        $this->assertSame(3, AuditLog::where('action', 'updated')->count());
    }

    public function test_admin_cannot_demote_or_deactivate_themselves(): void
    {
        $admin = $this->actingAsMember(Role::Admin);
        $org = current_organization();
        $this->memberOf($org, Role::Admin); // hay otro admin
        $self = Membership::where('organization_id', $org->id)->where('user_id', $admin->id)->sole();

        $this->put("/personal/cuentas/{$self->id}", ['role' => 'consejo'])->assertSessionHasErrors('role');
        $this->post("/personal/cuentas/{$self->id}/desactivar")->assertSessionHasErrors('active');

        $self->refresh();
        $this->assertSame(Role::Admin, $self->role);
        $this->assertTrue($self->active);
    }

    public function test_accounts_work_when_personal_module_is_disabled(): void
    {
        $org = Organization::factory()->create(['modules' => ['personal' => false]]);
        $this->actingAsMember(Role::Admin, $org);
        $m = $this->memberOf($org, Role::Terapeuta);

        $this->get('/personal/cuentas')->assertOk()->assertInertia(fn ($page) => $page->where('personalActive', false));
        $this->put("/personal/cuentas/{$m->id}", ['role' => 'administrativo'])->assertSessionHasNoErrors();
    }

    public function test_memberships_of_other_centers_are_not_reachable(): void
    {
        $orgB = Organization::factory()->create();
        $foreign = $this->memberOf($orgB, Role::Terapeuta);

        $this->actingAsMember(Role::Admin);

        $this->get('/personal/cuentas')->assertInertia(fn ($page) => $page->has('accounts', 1));
        $this->put("/personal/cuentas/{$foreign->id}", ['role' => 'admin'])->assertNotFound();
        $this->post("/personal/cuentas/{$foreign->id}/desactivar")->assertNotFound();
        $this->assertSame(Role::Terapeuta, $foreign->fresh()->role);
    }
}
