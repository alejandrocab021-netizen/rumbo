<?php

namespace Tests\Feature\Core;

use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\Organization;
use App\Models\User;
use App\Support\Audit;
use App\Support\Folio;
use App\Support\Tenancy\CurrentOrganization;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class TenancyTest extends TestCase
{
    use RefreshDatabase;

    public function test_models_only_see_rows_of_the_current_center(): void
    {
        $a = Organization::factory()->create();
        $b = Organization::factory()->create();

        $this->useOrganization($a);
        Audit::log('created', null, 'evento de A');
        $this->useOrganization($b);
        Audit::log('created', null, 'evento de B');

        $this->assertSame(['evento de B'], AuditLog::pluck('description')->all());

        $this->useOrganization($a);
        $this->assertSame(['evento de A'], AuditLog::pluck('description')->all());
    }

    public function test_without_a_current_center_nothing_is_returned(): void
    {
        $this->useOrganization(Organization::factory()->create());
        Audit::log('created', null, 'x');

        app(CurrentOrganization::class)->set(null);

        $this->assertSame(0, AuditLog::count());
    }

    public function test_subdomain_selects_the_center_and_rejects_non_members(): void
    {
        $mine = Organization::factory()->create(['slug' => 'mio']);
        $other = Organization::factory()->create(['slug' => 'otro']);
        $user = User::factory()->create();
        $mine->addMember($user, Role::Admin);
        $this->actingAs($user);

        $this->get('http://mio.rumbo.test/dashboard')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('organization.slug', 'mio'));

        $this->get('http://otro.rumbo.test/dashboard')->assertForbidden();
        $this->get('http://noexiste.rumbo.test/dashboard')->assertNotFound();
    }

    public function test_folios_are_consecutive_per_center(): void
    {
        $a = Organization::factory()->create();
        $b = Organization::factory()->create();

        $this->useOrganization($a);
        $this->assertSame(1, Folio::next('receipt'));
        $this->assertSame(2, Folio::next('receipt'));
        $this->assertSame('R-001', Folio::format('resident', 'R-'));

        $this->useOrganization($b);
        $this->assertSame(40, Folio::next('receipt', 40));
        $this->assertSame(41, Folio::next('receipt', 40));
    }

    public function test_audit_log_cannot_be_modified_in_the_database(): void
    {
        $this->useOrganization(Organization::factory()->create());
        $log = Audit::log('viewed', null, 'consultó algo');

        $this->expectException(QueryException::class);
        DB::table('audit_logs')->where('id', $log->id)->update(['description' => 'cambiado']);
    }
}
