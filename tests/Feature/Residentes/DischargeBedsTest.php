<?php

namespace Tests\Feature\Residentes;

use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\Bed;
use App\Models\ClinicalSession;
use App\Models\Prescription;
use App\Models\ResidenceArea;
use App\Models\ResidentAppointment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DischargeBedsTest extends TestCase
{
    use RefreshDatabase, ResidentesHelpers;

    public function test_discharge_frees_bed_cancels_agenda_and_stops_medication(): void
    {
        $this->actingAsMember(Role::Administrativo);
        $bed = $this->bed();
        $resident = $this->resident(['bed_id' => $bed->id, 'residence_area_id' => $bed->residence_area_id]);
        $appointment = ResidentAppointment::create(['resident_id' => $resident->id, 'type' => 'individual', 'scheduled_at' => now()->addDay(), 'status' => 'pendiente']);
        $p = Prescription::factory()->create(['resident_id' => $resident->id]);

        $this->assertSame(0, Bed::query()->free()->count());

        $this->post("/residentes/{$resident->id}/egreso", [])->assertSessionHasErrors(['status', 'discharge_date', 'discharge_reason']);

        $this->post("/residentes/{$resident->id}/egreso", [
            'status' => 'egresado',
            'discharge_date' => now()->toDateString(),
            'discharge_reason' => 'Concluyó el programa.',
        ])->assertSessionHasNoErrors();

        $resident->refresh();
        $this->assertSame('egresado', $resident->status);
        $this->assertNull($resident->bed_id);
        $this->assertSame($bed->residence_area_id, $resident->residence_area_id);
        $this->assertSame(1, Bed::query()->free()->count());
        $this->assertSame('cancelada', $appointment->fresh()->status);
        $this->assertFalse($p->fresh()->active);
        $this->assertTrue(AuditLog::where('action', 'discharged')->exists());

        // No se puede egresar dos veces.
        $this->post("/residentes/{$resident->id}/egreso", [
            'status' => 'baja', 'discharge_date' => now()->toDateString(), 'discharge_reason' => 'x',
        ])->assertSessionHasErrors('status');
    }

    public function test_assignment_update_moves_bed_and_program_weeks(): void
    {
        $this->actingAsMember(Role::Admin);
        $old = $this->bed('Valoración y desintoxicación', '1');
        $new = $this->bed('Área de hombres', '3');
        $resident = $this->resident(['bed_id' => $old->id, 'residence_area_id' => $old->residence_area_id, 'status' => 'valoracion']);

        $this->put("/residentes/{$resident->id}/asignacion", [
            'status' => 'tratamiento', 'program_weeks' => 16, 'bed_id' => $new->id,
        ])->assertSessionHasNoErrors();

        $resident->refresh();
        $this->assertSame('tratamiento', $resident->status);
        $this->assertSame(16, $resident->program_weeks);
        $this->assertSame($new->id, $resident->bed_id);
        $this->assertSame($new->residence_area_id, $resident->residence_area_id);

        $this->get("/residentes/{$resident->id}")
            ->assertInertia(fn (Assert $page) => $page->where('progress.weeks', 16)->where('progress.week', 6));
    }

    public function test_beds_admin_and_occupancy(): void
    {
        $this->actingAsMember(Role::Administrativo);

        $this->post('/residentes/camas/areas', ['name' => 'Área de mujeres', 'beds' => 3])->assertSessionHasNoErrors();
        $this->post('/residentes/camas/areas', ['name' => 'Área de mujeres'])->assertSessionHasErrors('name');

        $area = ResidenceArea::firstOrFail();
        $this->assertSame(3, $area->beds()->count());

        $this->post('/residentes/camas', ['residence_area_id' => $area->id, 'label' => '4'])->assertSessionHasNoErrors();
        $this->post('/residentes/camas', ['residence_area_id' => $area->id, 'label' => '4'])->assertSessionHasErrors('label');

        $bed = $area->beds()->where('label', '1')->first();
        $this->resident(['bed_id' => $bed->id]);

        $this->put("/residentes/camas/{$bed->id}", ['active' => false])->assertSessionHasErrors('bed');
        $this->delete("/residentes/camas/{$bed->id}")->assertSessionHasErrors('bed');
        $this->delete("/residentes/camas/areas/{$area->id}")->assertSessionHasErrors('area');

        $free = $area->beds()->where('label', '2')->first();
        $this->put("/residentes/camas/{$free->id}", ['active' => false])->assertSessionHasNoErrors();
        $this->assertFalse($free->fresh()->active);

        $this->get('/residentes/camas')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('residentes/camas')
                ->where('summary.total', 3)
                ->where('summary.occupied', 1)
                ->where('areas.0.beds.0.occupant.folio', 'R-001'));
    }

    public function test_beds_page_requires_manage_and_is_isolated(): void
    {
        $orgB = $this->org();
        $this->useOrganization($orgB);
        $foreignBed = $this->bed('Ajena');

        $this->actingAsMember(Role::Terapeuta);
        $this->get('/residentes/camas')->assertForbidden();

        $this->actingAsMember(Role::Admin);
        $this->get('/residentes/camas')->assertInertia(fn (Assert $page) => $page->has('areas', 0));
        $this->delete("/residentes/camas/{$foreignBed->id}")->assertNotFound();
        $this->put("/residentes/camas/areas/{$foreignBed->residence_area_id}", ['name' => 'X'])->assertNotFound();
    }

    public function test_sheet_pdf_is_exported_without_clinical_notes(): void
    {
        $this->actingAsMember(Role::Consejo);
        $resident = $this->resident();
        ClinicalSession::factory()->create(['resident_id' => $resident->id, 'note' => 'NOTA-SECRETA']);

        $response = $this->get("/residentes/{$resident->id}/ficha");
        $response->assertOk();
        $this->assertSame('application/pdf', $response->headers->get('content-type'));
        $this->assertTrue(AuditLog::where('action', 'exported')->where('subject_id', $resident->id)->exists());

        $html = view('pdf.residente-ficha', [
            'org' => current_organization(), 'logo' => null, 'photo' => null, 'resident' => $resident->load('planItems', 'consents'),
            'week' => 1, 'consents' => collect(), 'generatedAt' => now(), 'generatedBy' => 'Prueba',
        ])->render();
        $this->assertStringContainsString($resident->folio, $html);
        $this->assertStringNotContainsString('NOTA-SECRETA', $html);
        $this->assertStringNotContainsString('Alcohol', $html);
    }
}
