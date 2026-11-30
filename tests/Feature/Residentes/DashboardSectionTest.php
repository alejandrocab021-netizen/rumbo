<?php

namespace Tests\Feature\Residentes;

use App\Enums\Role;
use App\Models\Organization;
use App\Models\Prescription;
use App\Models\ResidentAppointment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DashboardSectionTest extends TestCase
{
    use RefreshDatabase, ResidentesHelpers;

    private function section(array $sections): ?array
    {
        return collect($sections)->firstWhere('key', 'residentes');
    }

    public function test_dashboard_shows_occupancy_agenda_and_pending_medication(): void
    {
        $this->actingAsMember(Role::Consejo);
        $b1 = $this->bed('Área de hombres', '1');
        $this->bed('Área de hombres', '2');
        $this->bed('Área de mujeres', '1');
        $this->bed('Área de mujeres', '2');

        $r1 = $this->resident(['bed_id' => $b1->id]);
        $r2 = $this->resident(['status' => 'valoracion']);
        $this->resident(['status' => 'egresado', 'discharge_date' => now()->toDateString()]);

        ResidentAppointment::create(['resident_id' => $r1->id, 'type' => 'individual', 'scheduled_at' => now()->setTime(9, 0), 'status' => 'realizada']);
        ResidentAppointment::create(['resident_id' => $r2->id, 'type' => 'valoracion_medica', 'scheduled_at' => now()->setTime(12, 0), 'status' => 'pendiente']);
        ResidentAppointment::create(['resident_id' => $r2->id, 'type' => 'individual', 'scheduled_at' => now()->addDay(), 'status' => 'pendiente']);
        Prescription::factory()->create(['resident_id' => $r1->id, 'schedule' => ['08:00', '20:00']]);

        $this->get('/dashboard')->assertOk()->assertInertia(function (Assert $page) {
            $data = $this->section($page->toArray()['props']['sections'])['data'];

            $this->assertSame(2, $data['active']);
            $this->assertSame(4, $data['beds_total']);
            $this->assertSame(50, $data['occupancy']);
            $this->assertSame(2, $data['sessions_scheduled']);
            $this->assertSame(1, $data['sessions_done']);
            $this->assertCount(2, $data['agenda']);
            $this->assertSame('09:00', $data['agenda'][0]['time']);
            $this->assertSame(2, $data['meds_pending']);
            $this->assertSame([
                ['name' => 'Área de hombres', 'occupied' => 1, 'total' => 2],
                ['name' => 'Área de mujeres', 'occupied' => 0, 'total' => 2],
            ], $data['areas']);
        });
    }

    public function test_section_hidden_without_permission_or_module(): void
    {
        $this->actingAsMember(Role::Voluntario);
        $this->get('/dashboard')->assertInertia(fn (Assert $page) => $this->assertNull($this->section($page->toArray()['props']['sections'])));

        $org = Organization::factory()->create(['modules' => ['residencia' => false]]);
        $this->actingAsMember(Role::Admin, $org);
        $this->get('/dashboard')->assertInertia(fn (Assert $page) => $this->assertNull($this->section($page->toArray()['props']['sections'])));
    }
}
