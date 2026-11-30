<?php

namespace Tests\Feature\Residentes;

use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\ClinicalSession;
use App\Models\Resident;
use App\Models\ResidentAppointment;
use App\Models\TreatmentPlanItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ClinicalAccessTest extends TestCase
{
    use RefreshDatabase, ResidentesHelpers;

    private User $therapist;

    private User $otherTherapist;

    private User $doctor;

    private User $admin;

    private Resident $resident;

    private ClinicalSession $session;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = $this->actingAsMember(Role::Admin);
        $org = current_organization();
        $this->therapist = $this->staffMember($org, Role::Terapeuta, 'Mariana Torres');
        $this->otherTherapist = $this->staffMember($org, Role::Terapeuta, 'Jorge Ramos');
        $this->doctor = $this->staffMember($org, Role::Medico, 'Luis Herrera');

        $this->resident = $this->resident([
            'therapist_id' => $this->therapist->id,
            'physician_id' => $this->doctor->id,
        ]);
        $this->session = ClinicalSession::factory()->create([
            'resident_id' => $this->resident->id,
            'therapist_id' => $this->therapist->id,
            'recorded_by' => $this->therapist->id,
            'note' => 'Texto clínico muy confidencial',
        ]);
    }

    public function test_assigned_therapist_sees_clinical_data_and_note(): void
    {
        $this->actingAs($this->therapist);

        $this->get("/residentes/{$this->resident->id}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('residentes/show')
                ->where('resident.primary_substance', 'Alcohol')
                ->where('resident.admission_reason', 'Motivo confidencial de ingreso')
                ->where('can.viewClinical', true)
                ->where('can.writeClinical', true)
                ->where('sessions.0.can_view_note', true));

        $this->get("/residentes/{$this->resident->id}/sesiones/{$this->session->id}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('session.note', 'Texto clínico muy confidencial'));

        $this->assertTrue(AuditLog::where('action', 'viewed')->where('description', "consultó el expediente {$this->resident->folio}")->exists());
        $this->assertTrue(AuditLog::where('action', 'viewed')->where('subject_type', $this->session->getMorphClass())->exists());
    }

    public function test_admin_and_non_assigned_staff_see_confidential(): void
    {
        foreach ([$this->admin, $this->otherTherapist] as $user) {
            $this->actingAs($user);

            $this->get("/residentes/{$this->resident->id}")
                ->assertOk()
                ->assertInertia(fn (Assert $page) => $page
                    ->where('resident.primary_substance', null)
                    ->where('resident.admission_reason', null)
                    ->where('can.viewClinical', false)
                    ->where('sessions.0.can_view_note', false))
                ->assertDontSee('Texto clínico muy confidencial')
                ->assertDontSee('Motivo confidencial');

            $this->get("/residentes/{$this->resident->id}/sesiones/{$this->session->id}")->assertForbidden();
        }

        foreach ([Role::Consejo, Role::Administrativo, Role::Comite] as $role) {
            $this->actingAsMember($role, current_organization());
            $this->get("/residentes/{$this->resident->id}")
                ->assertOk()
                ->assertInertia(fn (Assert $page) => $page->where('resident.primary_substance', null)->where('medication', null));
            $this->get("/residentes/{$this->resident->id}/sesiones/{$this->session->id}")->assertForbidden();
        }
    }

    public function test_policy_rules(): void
    {
        $this->assertTrue($this->therapist->can('viewClinical', $this->resident));
        $this->assertTrue($this->doctor->can('viewClinical', $this->resident));
        $this->assertFalse($this->otherTherapist->can('viewClinical', $this->resident));
        $this->assertFalse($this->admin->can('viewClinical', $this->resident));

        // Responsable de un elemento del plan = asignado.
        TreatmentPlanItem::factory()->create(['resident_id' => $this->resident->id, 'therapy_type' => 'grupal', 'responsible_id' => $this->otherTherapist->id]);
        $this->assertTrue($this->otherTherapist->can('viewClinical', $this->resident));
        $this->assertTrue($this->otherTherapist->can('writeClinical', $this->resident));

        // Quien registró la sesión puede ver esa nota aunque ya no esté asignado.
        $outsider = $this->staffMember(current_organization(), Role::Terapeuta);
        $own = ClinicalSession::factory()->create(['resident_id' => $this->resident->id, 'recorded_by' => $outsider->id]);
        $this->assertTrue($outsider->can('view', $own));
        $this->assertFalse($outsider->can('view', $this->session));
        $this->assertFalse($outsider->can('viewClinical', $this->resident));

        // Medicación: médico y administración la gestionan; terapeuta asignado solo la ve.
        $this->assertTrue($this->doctor->can('manageMedication', $this->resident));
        $this->assertTrue($this->admin->can('manageMedication', $this->resident));
        $this->assertFalse($this->therapist->can('manageMedication', $this->resident));
        $this->assertTrue($this->therapist->can('viewMedication', $this->resident));
    }

    public function test_assigned_therapist_registers_session_and_next_session_feeds_agenda(): void
    {
        $this->actingAs($this->therapist);
        $pending = ResidentAppointment::create([
            'resident_id' => $this->resident->id, 'type' => 'individual', 'therapist_id' => $this->therapist->id,
            'scheduled_at' => now()->setTime(9, 0), 'status' => 'pendiente',
        ]);

        $this->get("/residentes/{$this->resident->id}/sesiones/nueva")->assertOk();

        $this->post("/residentes/{$this->resident->id}/sesiones", [
            'type' => 'individual',
            'therapist_id' => $this->therapist->id,
            'session_date' => now()->toDateString(),
            'session_time' => '09:05',
            'duration_minutes' => 50,
            'attendance' => 'asistio',
            'evolution' => 'favorable',
            'note' => 'Avance notable en prevención de recaídas.',
            'agreements' => 'Escribir carta a su familia.',
            'next_session_date' => now()->addDays(3)->toDateString(),
            'next_session_time' => '10:30',
        ])->assertRedirect("/residentes/{$this->resident->id}?tab=sesiones");

        $session = ClinicalSession::latest('id')->first();
        $this->assertSame('Avance notable en prevención de recaídas.', $session->note);
        $this->assertSame($this->therapist->id, $session->recorded_by);
        $this->assertStringNotContainsString('recaídas', DB::table('clinical_sessions')->where('id', $session->id)->value('note'));

        $this->assertSame('realizada', $pending->fresh()->status);
        $this->assertSame($session->id, $pending->fresh()->clinical_session_id);
        $next = ResidentAppointment::where('source_session_id', $session->id)->first();
        $this->assertNotNull($next);
        $this->assertSame('pendiente', $next->status);
        $this->assertSame(now()->addDays(3)->toDateString().' 10:30', $next->scheduled_at->format('Y-m-d H:i'));
    }

    public function test_note_is_required(): void
    {
        $this->actingAs($this->therapist);

        $this->post("/residentes/{$this->resident->id}/sesiones", [
            'type' => 'individual', 'therapist_id' => $this->therapist->id,
            'session_date' => now()->toDateString(), 'attendance' => 'asistio', 'note' => '',
        ])->assertSessionHasErrors('note');
    }

    public function test_non_assigned_or_non_clinical_users_cannot_register_sessions(): void
    {
        foreach ([$this->otherTherapist, $this->admin] as $user) {
            $this->actingAs($user);
            $this->get("/residentes/{$this->resident->id}/sesiones/nueva")->assertForbidden();
            $this->post("/residentes/{$this->resident->id}/sesiones", [
                'type' => 'individual', 'therapist_id' => $this->therapist->id,
                'session_date' => now()->toDateString(), 'attendance' => 'asistio', 'note' => 'x',
            ])->assertForbidden();
            $this->post("/residentes/{$this->resident->id}/plan", [
                'therapy_type' => 'grupal', 'frequency' => 'Diario', 'status' => 'activa',
            ])->assertForbidden();
        }
    }

    public function test_assigned_staff_manages_treatment_plan(): void
    {
        $this->actingAs($this->therapist);

        $this->post("/residentes/{$this->resident->id}/plan", [
            'therapy_type' => 'grupal', 'responsible_id' => $this->otherTherapist->id,
            'frequency' => '5 veces por semana', 'status' => 'activa',
        ])->assertSessionHasNoErrors();

        $item = TreatmentPlanItem::firstOrFail();
        $this->put("/residentes/{$this->resident->id}/plan/{$item->id}", [
            'therapy_type' => 'grupal', 'responsible_id' => $this->otherTherapist->id,
            'frequency' => '3 veces por semana', 'status' => 'pausada',
        ])->assertSessionHasNoErrors();
        $this->assertSame('pausada', $item->fresh()->status);

        $this->delete("/residentes/{$this->resident->id}/plan/{$item->id}");
        $this->assertSame(0, TreatmentPlanItem::count());
    }
}
