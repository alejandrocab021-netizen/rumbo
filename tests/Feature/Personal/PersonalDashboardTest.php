<?php

namespace Tests\Feature\Personal;

use App\Enums\Role;
use App\Models\Agreement;
use App\Models\Organization;
use App\Models\StaffEvent;
use App\Models\StaffMember;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class PersonalDashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function seedData(): void
    {
        Agreement::create(['institution' => 'Fundación', 'purpose' => 'x', 'starts_on' => '2025-12-15', 'expires_on' => '2026-12-15']);
        Agreement::create(['institution' => 'Universidad', 'purpose' => 'x', 'starts_on' => '2025-09-01', 'expires_on' => '2027-08-31']);
        StaffEvent::create(['title' => 'Plática para familias', 'date' => '2026-12-12', 'time' => '10:00']);
        StaffMember::create(['type' => 'colaborador', 'name' => 'Ricardo Soto', 'position' => 'Mantenimiento', 'area' => 'servicios', 'status' => 'baja_pendiente']);
    }

    private function section($response): ?array
    {
        return collect($response->viewData('page')['props']['sections'])->firstWhere('key', 'personal');
    }

    public function test_committee_sees_pending_exits_and_expiring_agreements(): void
    {
        Carbon::setTestNow('2026-11-30 09:00:00');
        $this->actingAsMember(Role::Comite);
        $this->seedData();

        $section = $this->section($this->get('/dashboard')->assertOk());

        $this->assertNotNull($section);
        $this->assertCount(1, $section['data']['expiringAgreements']);
        $this->assertSame('Fundación', $section['data']['expiringAgreements'][0]['institution']);
        $this->assertSame(15, $section['data']['expiringAgreements'][0]['days_left']);
        $this->assertCount(1, $section['data']['upcomingEvents']);
        $this->assertCount(1, $section['data']['pendingExits']);
    }

    public function test_non_committee_does_not_get_pending_exits_and_clinical_staff_do_not_see_section(): void
    {
        Carbon::setTestNow('2026-11-30 09:00:00');
        $this->actingAsMember(Role::Administrativo);
        $this->seedData();

        $this->assertNull($this->section($this->get('/dashboard'))['data']['pendingExits']);

        $this->actingAsMember(Role::Terapeuta);
        $this->assertNull($this->section($this->get('/dashboard')));
    }

    public function test_hidden_when_module_disabled(): void
    {
        $this->actingAsMember(Role::Admin, Organization::factory()->create(['modules' => ['personal' => false]]));

        $this->assertNull($this->section($this->get('/dashboard')));
    }
}
