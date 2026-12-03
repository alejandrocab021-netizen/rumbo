<?php

namespace Tests\Feature\Residentes;

use App\Enums\Role;
use App\Models\ClinicalSession;
use App\Models\Prescription;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class MedicoPagesTest extends TestCase
{
    use RefreshDatabase, ResidentesHelpers;

    public function test_doctor_lists_own_patients_and_pending_assessments(): void
    {
        $doctor = $this->actingAsMember(Role::Medico);
        $other = $this->staffMember(current_organization(), Role::Medico, 'Otra');

        $mine = $this->resident(['physician_id' => $doctor->id]);
        $assessed = $this->resident(['physician_id' => $doctor->id]);
        $unassigned = $this->resident(['physician_id' => null]);
        $this->resident(['physician_id' => $other->id]);

        ClinicalSession::factory()->create([
            'resident_id' => $assessed->id, 'type' => 'valoracion_medica', 'attendance' => 'asistio',
            'therapist_id' => $doctor->id, 'session_date' => now()->subDay()->toDateString(),
        ]);

        $this->get('/medico/pacientes')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('medico/pacientes')
            ->where('view', 'pacientes')
            ->where('counts.pacientes', 2)
            ->where('counts.pendientes', 2)
            ->has('residents', 2));

        $this->get('/medico/pendientes')->assertOk()->assertInertia(function (Assert $page) use ($mine, $unassigned) {
            $ids = array_column($page->toArray()['props']['residents'], 'id');
            $this->assertEqualsCanonicalizing([$mine->id, $unassigned->id], $ids);
        });
    }

    public function test_doctor_sees_own_consultations_and_active_prescriptions(): void
    {
        $doctor = $this->actingAsMember(Role::Medico);
        $other = $this->staffMember(current_organization(), Role::Medico, 'Otra');
        $mine = $this->resident(['physician_id' => $doctor->id]);
        $theirs = $this->resident(['physician_id' => $other->id]);

        ClinicalSession::factory()->create(['resident_id' => $mine->id, 'type' => 'consulta_medica', 'therapist_id' => $doctor->id]);
        ClinicalSession::factory()->create(['resident_id' => $mine->id, 'type' => 'individual', 'therapist_id' => $doctor->id]);
        Prescription::factory()->create(['resident_id' => $mine->id, 'start_date' => now()->subDay()->toDateString(), 'end_date' => null]);
        Prescription::factory()->create(['resident_id' => $theirs->id, 'start_date' => now()->subDay()->toDateString(), 'end_date' => null]);

        $this->get('/medico/consultas')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('medico/consultas')->has('sessions', 1)->has('patients', 1));

        $this->get('/medico/recetas')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('medico/recetas')->has('prescriptions', 1)->where('prescriptions.0.resident_id', $mine->id));
    }

    public function test_non_doctors_cannot_open_doctor_pages(): void
    {
        $this->actingAsMember(Role::Admin);

        foreach (['pacientes', 'pendientes', 'consultas', 'recetas'] as $page) {
            $this->get("/medico/{$page}")->assertForbidden();
        }
    }
}
