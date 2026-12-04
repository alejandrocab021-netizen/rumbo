<?php

namespace Tests\Feature\Core;

use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\Organization;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_update_center_settings(): void
    {
        $this->actingAsMember(Role::Admin);
        $org = current_organization();

        $this->get('/configuracion')->assertOk();

        $this->post('/configuracion', [
            'name' => 'Centro Nuevo',
            'system_name' => 'Sistema Esperanza',
            'receipt_start_folio' => 42,
            'beds_total' => 30,
            'modules' => ['residencia' => true, 'finanzas' => false, 'personal' => true, 'comite' => false],
        ])->assertRedirect()->assertSessionHasNoErrors();

        $org->refresh();
        $this->assertSame('Centro Nuevo', $org->name);
        $this->assertSame('Sistema Esperanza', $org->system_name);
        $this->assertFalse($org->hasModule('finanzas'));
        $this->assertSame(1, AuditLog::where('action', 'updated')->count());
    }

    public function test_login_shows_system_name_of_the_only_center(): void
    {
        Organization::factory()->create(['system_name' => 'Sistema Esperanza']);

        $this->get('/login')
            ->assertSee('<title>Sistema Esperanza</title>', false)
            ->assertInertia(fn (Assert $page) => $page
                ->where('organization.system_name', 'Sistema Esperanza'));

        Organization::query()->update(['system_name' => null, 'short_name' => 'Centro Luz']);
        $this->get('/login')->assertSee('<title>Centro Luz</title>', false);

        Organization::factory()->create();

        $this->get('/login')->assertInertia(fn (Assert $page) => $page->where('organization', null));
    }

    public function test_other_roles_cannot_edit_settings(): void
    {
        $this->actingAsMember(Role::Terapeuta);

        $this->get('/configuracion')->assertForbidden();
        $this->post('/configuracion', ['name' => 'x'])->assertForbidden();
    }
}
