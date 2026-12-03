<?php

namespace Tests\Feature\Residentes;

use App\Enums\Role;
use App\Models\ClinicalSession;
use App\Models\MedicalAssessment;
use App\Models\Prescription;
use App\Models\ResidentAppointment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class MedicoDashboardTest extends TestCase
{
    use RefreshDatabase, ResidentesHelpers;

    public function test_doctor_sees_own_panel_with_pending_assessments_meds_agenda_and_alerts(): void
    {
        $doctor = $this->actingAsMember(Role::Medico);
        $other = $this->staffMember(current_organization(), Role::Medico, 'Otra');

        $pending = $this->resident(['physician_id' => $doctor->id, 'status' => 'valoracion', 'admission_date' => now()->subDays(2)->toDateString()]);
        $assessed = $this->resident(['physician_id' => $doctor->id]);
        $unassigned = $this->resident(['physician_id' => null]);
        $this->resident(['physician_id' => $other->id]); // de otro médico: no aparece

        $session = ClinicalSession::factory()->create([
            'resident_id' => $assessed->id, 'type' => 'valoracion_medica', 'attendance' => 'asistio',
            'therapist_id' => $doctor->id, 'session_date' => now()->subDay()->toDateString(),
        ]);
        MedicalAssessment::create([
            'resident_id' => $assessed->id, 'clinical_session_id' => $session->id,
            'diagnosis' => 'Abstinencia', 'withdrawal_risk' => 'severo',
        ]);

        ResidentAppointment::create(['resident_id' => $pending->id, 'type' => 'valoracion_medica', 'therapist_id' => $doctor->id,
            'scheduled_at' => now()->setTime(23, 0), 'status' => 'pendiente']);
        Prescription::factory()->create(['resident_id' => $assessed->id, 'schedule' => ['00:00', '23:59'],
            'start_date' => now()->toDateString(), 'end_date' => now()->addDay()->toDateString()]);

        $this->get('/dashboard')->assertOk()->assertInertia(function (Assert $page) use ($pending, $unassigned) {
            $sections = collect($page->toArray()['props']['sections']);
            $this->assertNull($sections->firstWhere('key', 'residentes'));
            $data = $sections->firstWhere('key', 'medico')['data'];

            $this->assertSame(2, $data['patients']);
            $this->assertEqualsCanonicalizing([$pending->id, $unassigned->id], array_column($data['pending_assessments'], 'id'));
            $this->assertCount(1, $data['agenda']);
            $this->assertSame(2, $data['meds']['pending']);
            $this->assertSame(1, $data['meds']['overdue']);
            $this->assertSame(['danger', 'info'], array_column($data['alerts'], 'tone'));
        });
    }

    public function test_other_roles_do_not_get_the_doctor_panel(): void
    {
        $this->actingAsMember(Role::Admin);
        $this->resident();

        $this->get('/dashboard')->assertInertia(function (Assert $page) {
            $keys = array_column($page->toArray()['props']['sections'], 'key');
            $this->assertNotContains('medico', $keys);
            $this->assertContains('residentes', $keys);
        });
    }
}
