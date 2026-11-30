<?php

namespace Tests\Feature\Residentes;

use App\Enums\Role;
use App\Models\MedicationAdministration;
use App\Models\Prescription;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class MedicationTest extends TestCase
{
    use RefreshDatabase, ResidentesHelpers;

    public function test_doctor_prescribes_and_records_todays_administration(): void
    {
        $doctor = $this->actingAsMember(Role::Medico);
        $resident = $this->resident(['physician_id' => $doctor->id]);

        $this->post("/residentes/{$resident->id}/medicacion", [
            'medication' => 'Naltrexona',
            'dose' => '50 mg, 1 tableta',
            'schedule' => ['14:00', '08:00'],
            'start_date' => now()->subDay()->toDateString(),
            'instructions' => 'Con alimentos.',
        ])->assertSessionHasNoErrors();

        $p = Prescription::firstOrFail();
        $this->assertSame(['08:00', '14:00'], $p->schedule);
        $this->assertNotSame('Naltrexona', DB::table('prescriptions')->value('medication'));

        $slots = MedicationAdministration::slotsFor(now(), $resident->id);
        $this->assertCount(2, $slots);
        $this->assertSame(['pendiente', 'pendiente'], array_column($slots, 'status'));

        $this->post("/residentes/{$resident->id}/medicacion/{$p->id}/administraciones", ['time' => '08:00', 'status' => 'administrado'])
            ->assertSessionHasNoErrors();
        $this->post("/residentes/{$resident->id}/medicacion/{$p->id}/administraciones", ['time' => '12:00', 'status' => 'administrado'])
            ->assertSessionHasErrors('time');

        $record = MedicationAdministration::firstOrFail();
        $this->assertSame('administrado', $record->status);
        $this->assertSame($doctor->id, $record->administered_by);
        $this->assertNotNull($record->administered_at);

        $this->get("/residentes/{$resident->id}")
            ->assertInertia(fn (Assert $page) => $page
                ->where('can.manageMedication', true)
                ->has('medication.today', 2)
                ->where('medication.today.0.status', 'administrado')
                ->where('medication.today.1.status', 'pendiente'));

        $this->post("/residentes/{$resident->id}/medicacion/{$p->id}/suspender")->assertSessionHasNoErrors();
        $this->assertFalse($p->fresh()->active);
        $this->assertCount(0, MedicationAdministration::slotsFor(now(), $resident->id));
    }

    public function test_non_medication_roles_cannot_prescribe_or_administer(): void
    {
        $this->actingAsMember(Role::Admin);
        $resident = $this->resident();
        $p = Prescription::factory()->create(['resident_id' => $resident->id]);
        $org = current_organization();

        foreach ([Role::Terapeuta, Role::Administrativo, Role::Consejo] as $role) {
            $this->actingAs($this->staffMember($org, $role));
            $this->post("/residentes/{$resident->id}/medicacion", [
                'medication' => 'X', 'dose' => '1', 'schedule' => ['08:00'], 'start_date' => now()->toDateString(),
            ])->assertForbidden();
            $this->post("/residentes/{$resident->id}/medicacion/{$p->id}/administraciones", ['time' => '08:00', 'status' => 'administrado'])
                ->assertForbidden();
        }

        $this->assertSame(1, Prescription::count());
        $this->assertSame(0, MedicationAdministration::count());
    }

    public function test_prescription_of_another_resident_is_not_found(): void
    {
        $this->actingAsMember(Role::Medico);
        $a = $this->resident();
        $b = $this->resident();
        $p = Prescription::factory()->create(['resident_id' => $b->id]);

        $this->post("/residentes/{$a->id}/medicacion/{$p->id}/administraciones", ['time' => '08:00', 'status' => 'administrado'])
            ->assertNotFound();
    }
}
