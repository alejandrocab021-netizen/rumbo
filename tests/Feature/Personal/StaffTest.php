<?php

namespace Tests\Feature\Personal;

use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\Membership;
use App\Models\Organization;
use App\Models\StaffMember;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class StaffTest extends TestCase
{
    use RefreshDatabase;

    private function collaborator(array $overrides = []): array
    {
        return array_merge([
            'type' => 'colaborador',
            'name' => 'Laura Vega Ríos',
            'phone' => '984 111 2222',
            'email' => '',
            'position' => 'Trabajo social',
            'area' => 'clinica',
            'start_date' => '2026-12-01',
            'contract_type' => 'tiempo_completo',
            'system_role' => '',
        ], $overrides);
    }

    public function test_staff_viewers_see_the_lists_and_others_get_403(): void
    {
        $this->actingAsMember(Role::Administrativo);
        StaffMember::create(['type' => 'colaborador', 'name' => 'Elena Cruz', 'position' => 'Cocina', 'area' => 'servicios']);
        StaffMember::create(['type' => 'voluntario', 'name' => 'Tomás Ruiz', 'activity' => 'talleres', 'monthly_hours' => 8]);

        $this->get('/personal')->assertOk()->assertInertia(fn ($page) => $page
            ->component('personal/index')
            ->where('counts.colaboradores', 1)
            ->where('counts.voluntarios', 1)
            ->has('collaborators', 1)
            ->where('collaborators.0.name', 'Elena Cruz')
            ->where('collaborators.0.area', 'Servicios'));

        $this->get('/personal?pestana=voluntarios')->assertInertia(fn ($page) => $page
            ->has('volunteers', 1)
            ->where('volunteers.0.activity', 'Talleres de oficios'));

        // Administrativo puede ver pero no dar altas.
        $this->get('/personal/nuevo')->assertForbidden();
        $this->post('/personal', $this->collaborator())->assertForbidden();

        foreach ([Role::Terapeuta, Role::Medico, Role::Voluntario] as $role) {
            $this->actingAsMember($role);
            $this->get('/personal')->assertForbidden();
        }
    }

    public function test_module_disabled_returns_404(): void
    {
        $org = Organization::factory()->create(['modules' => ['personal' => false, 'comite' => true]]);
        $this->actingAsMember(Role::Admin, $org);

        $this->get('/personal')->assertNotFound();
        $this->get('/personal/nuevo')->assertNotFound();
        // Las cuentas de acceso siguen disponibles.
        $this->get('/personal/cuentas')->assertOk();
    }

    public function test_consejo_registers_a_collaborator_without_access(): void
    {
        $this->actingAsMember(Role::Consejo);

        $this->post('/personal', $this->collaborator())->assertRedirect();

        $member = StaffMember::sole();
        $this->assertSame('Laura Vega Ríos', $member->name);
        $this->assertSame('clinica', $member->area);
        $this->assertSame('activo', $member->status);
        $this->assertNull($member->user_id);
        $this->assertTrue(AuditLog::where('action', 'created')->where('subject_id', $member->id)->exists());
    }

    public function test_position_is_required_for_collaborators(): void
    {
        $this->actingAsMember(Role::Admin);

        $this->post('/personal', $this->collaborator(['position' => '', 'name' => '']))
            ->assertSessionHasErrors(['position', 'name']);
    }

    public function test_granting_access_creates_verified_user_and_sends_password_link(): void
    {
        Notification::fake();
        $this->actingAsMember(Role::Consejo);
        $org = current_organization();

        $this->post('/personal', $this->collaborator(['system_role' => 'terapeuta', 'email' => '']))
            ->assertSessionHasErrors('email');

        $this->post('/personal', $this->collaborator(['system_role' => 'terapeuta', 'email' => 'Laura@Centro.test']))
            ->assertRedirect();

        $user = User::where('email', 'laura@centro.test')->sole();
        $this->assertNotNull($user->email_verified_at);
        $membership = Membership::where('organization_id', $org->id)->where('user_id', $user->id)->sole();
        $this->assertSame(Role::Terapeuta, $membership->role);
        $this->assertTrue($membership->active);
        $this->assertSame($user->id, StaffMember::sole()->user_id);
        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_consejo_cannot_grant_admin_roles_but_admin_can(): void
    {
        Notification::fake();
        $this->actingAsMember(Role::Consejo);

        $this->post('/personal', $this->collaborator(['system_role' => 'admin', 'email' => 'x@centro.test']))
            ->assertSessionHasErrors('system_role');

        $this->actingAsMember(Role::Admin);
        $this->post('/personal', $this->collaborator(['system_role' => 'comite', 'email' => 'x@centro.test']))
            ->assertSessionHasNoErrors();

        $this->assertSame(Role::Comite, User::where('email', 'x@centro.test')->sole()->organizations()->first()->pivot->role);
    }

    public function test_existing_member_gets_role_updated_and_user_is_reused(): void
    {
        Notification::fake();
        $this->actingAsMember(Role::Admin);
        $org = current_organization();
        $existing = User::factory()->create(['email' => 'jorge@centro.test', 'email_verified_at' => null]);
        $org->addMember($existing, Role::Administrativo);

        $this->post('/personal', $this->collaborator(['name' => 'Jorge Ramos', 'system_role' => 'medico', 'email' => 'jorge@centro.test']))
            ->assertSessionHasNoErrors();

        $this->assertSame(1, User::where('email', 'jorge@centro.test')->count());
        $this->assertSame(Role::Medico, Membership::where('user_id', $existing->id)->sole()->role);
        $this->assertNotNull($existing->fresh()->email_verified_at);
        Notification::assertNothingSentTo($existing);
    }

    public function test_consejo_cannot_change_an_admin_account_through_an_alta(): void
    {
        $this->actingAsMember(Role::Consejo);
        $admin = User::factory()->create(['email' => 'jefa@centro.test']);
        current_organization()->addMember($admin, Role::Admin);

        $this->post('/personal', $this->collaborator(['system_role' => 'terapeuta', 'email' => 'jefa@centro.test']))
            ->assertSessionHasErrors('email');

        $this->assertSame(Role::Admin, Membership::where('user_id', $admin->id)->sole()->role);
        $this->assertSame(0, StaffMember::count());
    }

    public function test_volunteer_requires_confidentiality_commitment(): void
    {
        $this->actingAsMember(Role::Admin);
        $data = [
            'type' => 'voluntario',
            'name' => 'Andrea Paredes',
            'activity' => 'platicas',
            'monthly_hours' => 12,
            'availability' => 'Martes por la tarde',
            'start_date' => '2026-11-20',
            'confidentiality' => false,
        ];

        $this->post('/personal', $data)->assertSessionHasErrors('confidentiality');

        $this->post('/personal', [...$data, 'confidentiality' => true])->assertSessionHasNoErrors();

        $member = StaffMember::sole();
        $this->assertSame('voluntario', $member->type);
        $this->assertSame(12, $member->monthly_hours);
        $this->assertNotNull($member->confidentiality_accepted_at);
        $this->assertNull($member->user_id);
        $this->assertSame('Nuevo', $member->statusLabel());
    }

    public function test_centers_are_isolated(): void
    {
        $orgB = Organization::factory()->create();
        $this->useOrganization($orgB);
        $other = StaffMember::create(['type' => 'colaborador', 'name' => 'De otro centro', 'position' => 'X', 'area' => 'clinica']);

        $this->actingAsMember(Role::Admin);

        $this->get('/personal')->assertInertia(fn ($page) => $page->has('collaborators', 0));
        $this->get("/personal/{$other->id}")->assertNotFound();
        $this->post("/personal/{$other->id}/baja", ['exit_reason' => 'x', 'exit_date' => '2026-12-01'])->assertNotFound();
    }

    public function test_show_page(): void
    {
        $this->actingAsMember(Role::Comite);
        $m = StaffMember::create(['type' => 'colaborador', 'name' => 'Héctor Díaz', 'position' => 'Vigilancia', 'area' => 'servicios']);

        $this->get("/personal/{$m->id}")->assertOk()->assertInertia(fn ($page) => $page
            ->component('personal/show')
            ->where('member.name', 'Héctor Díaz'));
    }
}
