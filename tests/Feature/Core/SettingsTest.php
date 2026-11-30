<?php

namespace Tests\Feature\Core;

use App\Enums\Role;
use App\Models\AuditLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
            'primary_color' => '#112233',
            'receipt_start_folio' => 42,
            'beds_total' => 30,
            'modules' => ['residencia' => true, 'finanzas' => false, 'personal' => true, 'comite' => false],
        ])->assertRedirect()->assertSessionHasNoErrors();

        $org->refresh();
        $this->assertSame('Centro Nuevo', $org->name);
        $this->assertFalse($org->hasModule('finanzas'));
        $this->assertSame(1, AuditLog::where('action', 'updated')->count());
    }

    public function test_other_roles_cannot_edit_settings(): void
    {
        $this->actingAsMember(Role::Terapeuta);

        $this->get('/configuracion')->assertForbidden();
        $this->post('/configuracion', ['name' => 'x'])->assertForbidden();
    }
}
