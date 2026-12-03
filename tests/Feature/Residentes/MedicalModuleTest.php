<?php

namespace Tests\Feature\Residentes;

use App\Enums\Role;
use App\Models\ClinicalSession;
use App\Models\MedicalAssessment;
use App\Models\MedicalHistory;
use App\Models\MedicationAdministration;
use App\Models\Prescription;
use App\Models\Resident;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/** Módulo del médico: consultas, historia médica, prescripción y límites del rol. */
class MedicalModuleTest extends TestCase
{
    use RefreshDatabase, ResidentesHelpers;

    private User $doctor;

    private User $otherDoctor;

    private User $therapist;

    private Resident $resident;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAsMember(Role::Admin);
        $org = current_organization();
        $this->doctor = $this->staffMember($org, Role::Medico, 'Luis Herrera');
        $this->otherDoctor = $this->staffMember($org, Role::Medico, 'Otra Médica');
        $this->therapist = $this->staffMember($org, Role::Terapeuta, 'Mariana Torres');

        $this->resident = $this->resident([
            'therapist_id' => $this->therapist->id,
            'physician_id' => $this->doctor->id,
        ]);
    }

    /** @return array<string, mixed> */
    private function consultation(array $overrides = []): array
    {
        return [
            'type' => 'consulta_medica',
            'therapist_id' => $this->doctor->id,
            'session_date' => now()->toDateString(),
            'session_time' => '10:00',
            'attendance' => 'asistio',
            'note' => 'Evolución favorable; se mantiene tratamiento.',
            'systolic' => 120,
            'diastolic' => 80,
            'heart_rate' => 72,
            'temperature' => 36.6,
            'oxygen_saturation' => 100,
            'weight_kg' => 70,
            'height_cm' => 175,
            'chief_complaint' => 'Insomnio y ansiedad',
            'physical_exam' => 'Consciente, orientado, sin temblor.',
            'diagnosis' => 'Trastorno por consumo de alcohol, abstinencia leve',
            'withdrawal_risk' => 'leve',
            ...$overrides,
        ];
    }

    public function test_assigned_doctor_records_a_medical_consultation_with_vitals_and_diagnosis(): void
    {
        $this->actingAs($this->doctor);

        $this->get("/residentes/{$this->resident->id}/sesiones/nueva?tipo=consulta_medica")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('defaults.type', 'consulta_medica')
                ->where('medicalTypes', ['valoracion_medica', 'consulta_medica']));

        $this->post("/residentes/{$this->resident->id}/sesiones", $this->consultation())
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $assessment = MedicalAssessment::firstOrFail();
        $this->assertSame($this->resident->id, $assessment->resident_id);
        $this->assertSame(120, $assessment->systolic);
        $this->assertSame('Trastorno por consumo de alcohol, abstinencia leve', $assessment->diagnosis);
        $this->assertNotSame($assessment->diagnosis, DB::table('medical_assessments')->value('diagnosis'));

        $vitals = collect($assessment->vitals())->pluck('value', 'key');
        $this->assertSame('120/80 mmHg', $vitals['blood_pressure']);
        $this->assertSame('100%', $vitals['oxygen_saturation']);
        $this->assertSame('22.9', $vitals['bmi']);

        $this->get("/residentes/{$this->resident->id}")
            ->assertInertia(fn (Assert $page) => $page
                ->where('can.writeMedical', true)
                ->where('can.prescribe', true)
                ->has('medical.assessments', 1)
                ->where('medical.assessments.0.diagnosis', 'Trastorno por consumo de alcohol, abstinencia leve')
                ->where('progress.last_medical', now()->toDateString()));

        $session = ClinicalSession::firstOrFail();
        $this->get("/residentes/{$this->resident->id}/sesiones/{$session->id}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('session.medical.withdrawal_risk', 'Abstinencia leve')
                ->where('session.medical.vitals.0.value', '120/80 mmHg'));
    }

    public function test_medical_consultation_requires_diagnosis_valid_vitals_and_a_doctor(): void
    {
        $this->actingAs($this->doctor);

        $this->post("/residentes/{$this->resident->id}/sesiones", $this->consultation([
            'diagnosis' => '',
            'systolic' => 80,
            'diastolic' => 90,
            'temperature' => 50,
        ]))->assertSessionHasErrors(['diagnosis', 'diastolic', 'temperature']);

        $this->post("/residentes/{$this->resident->id}/sesiones", $this->consultation([
            'therapist_id' => $this->therapist->id,
        ]))->assertSessionHasErrors('therapist_id');

        $this->assertSame(0, ClinicalSession::count());
        $this->assertSame(0, MedicalAssessment::count());
    }

    public function test_therapist_cannot_record_medical_consultations_but_keeps_therapy_sessions(): void
    {
        $this->actingAs($this->therapist);

        $this->get("/residentes/{$this->resident->id}/sesiones/nueva")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('medicalTypes', [])
                ->where('types', fn ($types) => ! collect($types)->pluck('value')->contains('consulta_medica')));

        $this->post("/residentes/{$this->resident->id}/sesiones", $this->consultation())->assertForbidden();
        $this->assertSame(0, ClinicalSession::count());

        $this->put("/residentes/{$this->resident->id}/historia-medica", ['allergies' => 'Penicilina'])->assertForbidden();

        $this->get("/residentes/{$this->resident->id}")
            ->assertInertia(fn (Assert $page) => $page
                ->where('can.writeMedical', false)
                ->where('can.prescribe', false)
                ->has('medical'));
    }

    public function test_doctor_captures_medical_history_and_allergies_are_encrypted(): void
    {
        $this->actingAs($this->doctor);

        $this->put("/residentes/{$this->resident->id}/historia-medica", [
            'blood_type' => 'O+',
            'allergies' => 'Penicilina',
            'chronic_conditions' => 'Hipertensión arterial',
            'notes' => '   ',
        ])->assertSessionHasNoErrors()->assertRedirect("/residentes/{$this->resident->id}?tab=medico");

        $history = MedicalHistory::firstOrFail();
        $this->assertSame('Penicilina', $history->allergies);
        $this->assertNull($history->notes);
        $this->assertSame($this->doctor->id, $history->updated_by);
        $this->assertNotSame('Penicilina', DB::table('medical_histories')->value('allergies'));

        $this->put("/residentes/{$this->resident->id}/historia-medica", ['blood_type' => 'Z+'])
            ->assertSessionHasErrors('blood_type');

        // El terapeuta asignado la ve; administración no.
        $this->actingAs($this->therapist);
        $this->get("/residentes/{$this->resident->id}")
            ->assertInertia(fn (Assert $page) => $page->where('medical.history.allergies', 'Penicilina'));

        $admin = $this->staffMember(current_organization(), Role::Admin);
        $this->actingAs($admin);
        $this->get("/residentes/{$this->resident->id}")
            ->assertInertia(fn (Assert $page) => $page->where('medical', null));
    }

    public function test_only_the_assigned_doctor_prescribes_but_any_doctor_records_doses(): void
    {
        $prescription = Prescription::factory()->create([
            'resident_id' => $this->resident->id,
            'schedule' => ['08:00'],
            'start_date' => now()->subDay()->toDateString(),
        ]);

        $this->actingAs($this->otherDoctor);

        $this->post("/residentes/{$this->resident->id}/medicacion", [
            'medication' => 'Diazepam', 'dose' => '10 mg', 'schedule' => ['08:00'], 'start_date' => now()->toDateString(),
        ])->assertForbidden();
        $this->post("/residentes/{$this->resident->id}/medicacion/{$prescription->id}/suspender")->assertForbidden();

        // Registrar la toma del turno sí puede.
        $this->post("/residentes/{$this->resident->id}/medicacion/{$prescription->id}/administraciones", [
            'time' => '08:00', 'status' => 'administrado',
        ])->assertSessionHasNoErrors();
        $this->assertSame($this->otherDoctor->id, MedicationAdministration::firstOrFail()->administered_by);

        // Si se le asigna farmacoterapia en el plan, ya puede prescribir.
        $this->resident->planItems()->create([
            'therapy_type' => 'farmacoterapia', 'responsible_id' => $this->otherDoctor->id,
            'frequency' => 'Según prescripción', 'status' => 'activa',
        ]);
        $this->post("/residentes/{$this->resident->id}/medicacion", [
            'medication' => 'Tiamina', 'dose' => '100 mg', 'schedule' => ['09:00'], 'start_date' => now()->toDateString(),
        ])->assertSessionHasNoErrors();
        $this->assertSame(2, Prescription::count());
    }

    public function test_daily_medication_page_lists_all_doses_for_medication_staff(): void
    {
        $other = $this->resident(['physician_id' => $this->otherDoctor->id]);
        MedicalHistory::create(['resident_id' => $this->resident->id, 'allergies' => 'Sulfas']);
        foreach ([$this->resident, $other] as $r) {
            Prescription::factory()->create([
                'resident_id' => $r->id, 'schedule' => ['08:00', '20:00'], 'start_date' => now()->toDateString(),
            ]);
        }

        $this->actingAs($this->doctor);
        $this->get('/residentes/medicacion')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('residentes/medicacion')
                ->has('slots', 4)
                ->where('slots', fn ($slots) => collect($slots)->where('resident.mine', true)->count() === 2
                    && collect($slots)->where('resident.has_allergies', true)->count() === 2));

        $this->actingAs($this->therapist);
        $this->get('/residentes/medicacion')->assertForbidden();
    }

    public function test_doctor_cannot_edit_personal_data_admit_or_discharge(): void
    {
        $this->actingAs($this->doctor);

        $this->get('/residentes/nuevo')->assertForbidden();
        $this->post('/residentes', ['first_name' => 'X', 'last_name' => 'Y'])->assertForbidden();
        $this->put("/residentes/{$this->resident->id}/asignacion", [
            'status' => 'tratamiento', 'program_weeks' => 12, 'physician_id' => $this->doctor->id,
        ])->assertForbidden();
        $this->post("/residentes/{$this->resident->id}/egreso", [
            'status' => 'egresado', 'discharge_date' => now()->toDateString(), 'discharge_reason' => 'Alta',
        ])->assertForbidden();

        $this->assertTrue($this->resident->fresh()->isActive());

        $this->get("/residentes/{$this->resident->id}")
            ->assertInertia(fn (Assert $page) => $page->where('can.manage', false));
    }
}
