<?php

namespace Tests\Feature\Privacidad;

use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\Organization;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AuditLogTest extends TestCase
{
    use RefreshDatabase;

    public function test_lists_readable_entries_with_filters(): void
    {
        $admin = $this->actingAsMember(Role::Admin);
        $org = current_organization();
        $mariana = User::factory()->create(['name' => 'Mariana Torres']);
        $org->addMember($mariana, Role::Terapeuta);

        $this->actingAs($mariana);
        Audit::log('viewed', null, 'consultó el expediente R-014');
        $this->actingAs($admin);
        Audit::log('exported', null, 'exportó el listado de residentes');

        $this->get('/privacidad/bitacora')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('privacidad/bitacora')
                ->has('logs.data', 2)
                ->where('logs.data.1.user', 'Mariana Torres')
                ->where('logs.data.1.description', 'consultó el expediente R-014')
                ->has('users', 2));

        $this->get("/privacidad/bitacora?user={$mariana->id}")
            ->assertInertia(fn (Assert $page) => $page->has('logs.data', 1));

        $this->get('/privacidad/bitacora?action=exported')
            ->assertInertia(fn (Assert $page) => $page->has('logs.data', 1)
                ->where('logs.data.0.action_label', 'Exportación o impresión'));

        $tomorrow = now()->addDays(2)->toDateString();
        $this->get("/privacidad/bitacora?from={$tomorrow}")
            ->assertInertia(fn (Assert $page) => $page->has('logs.data', 0));
    }

    public function test_paginates(): void
    {
        $this->actingAsMember(Role::Admin);
        foreach (range(1, 30) as $i) {
            Audit::log('viewed', null, "consulta {$i}");
        }

        $this->get('/privacidad/bitacora?page=2')
            ->assertInertia(fn (Assert $page) => $page->has('logs.data', 5)->where('logs.total', 30));
    }

    public function test_export_csv_requires_manage_and_is_audited(): void
    {
        $this->actingAsMember(Role::Comite);
        $this->get('/privacidad/bitacora')->assertOk();
        $this->get('/privacidad/bitacora/exportar')->assertForbidden();

        $this->actingAsMember(Role::Admin);
        Audit::log('viewed', null, 'consultó el expediente R-001');

        $response = $this->get('/privacidad/bitacora/exportar');
        $response->assertOk();
        $csv = $response->streamedContent();

        $this->assertStringContainsString('"Fecha y hora",Usuario,Acción,Descripción', $csv);
        $this->assertStringContainsString('consultó el expediente R-001', $csv);
        $this->assertTrue(AuditLog::where('action', 'exported')->where('description', 'exportó la bitácora de accesos')->exists());
    }

    public function test_roles_without_permission_get_403(): void
    {
        $this->actingAsMember(Role::Medico);
        $this->get('/privacidad/bitacora')->assertForbidden();
    }

    public function test_never_shows_logs_of_another_center(): void
    {
        $this->useOrganization(Organization::factory()->create());
        Audit::log('viewed', null, 'consulta del centro B');

        $this->actingAsMember(Role::Admin);
        Audit::log('viewed', null, 'consulta del centro A');

        $this->get('/privacidad/bitacora')
            ->assertInertia(fn (Assert $page) => $page->has('logs.data', 1)
                ->where('logs.data.0.description', 'consulta del centro A'));

        $csv = $this->get('/privacidad/bitacora/exportar')->streamedContent();
        $this->assertStringNotContainsString('centro B', $csv);
    }
}
