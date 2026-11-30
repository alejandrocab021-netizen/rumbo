<?php

namespace Tests\Feature\Personal;

use App\Enums\Role;
use App\Models\Agreement;
use App\Models\AuditLog;
use App\Models\Organization;
use App\Models\StaffEvent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class EventsAndAgreementsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-11-30 10:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_events_crud_and_upcoming_list(): void
    {
        $this->actingAsMember(Role::Consejo);

        $this->post('/personal/eventos', [
            'title' => 'Taller de prevención de recaídas',
            'date' => '2026-12-04',
            'time' => '17:00',
            'location' => 'Salón de usos múltiples',
            'enrolled' => 18,
            'open_call' => false,
        ])->assertRedirect('/personal?pestana=eventos');

        StaffEvent::create(['title' => 'Evento pasado', 'date' => '2026-11-01']);

        $event = StaffEvent::where('title', 'like', 'Taller%')->sole();
        $this->assertSame(18, $event->enrolled);

        $this->get('/personal?pestana=eventos')->assertInertia(fn ($page) => $page
            ->has('upcomingEvents', 1)
            ->where('upcomingEvents.0.date', '2026-12-04')
            ->has('pastEvents', 1));

        $this->put("/personal/eventos/{$event->id}", [
            'title' => 'Taller actualizado', 'date' => '2026-12-05', 'open_call' => true,
        ])->assertSessionHasNoErrors();
        $this->assertTrue($event->fresh()->open_call);

        $this->post('/personal/eventos', ['title' => '', 'date' => 'x', 'time' => '25:99'])
            ->assertSessionHasErrors(['title', 'date', 'time']);

        $this->delete("/personal/eventos/{$event->id}")->assertRedirect();
        $this->assertNull(StaffEvent::find($event->id));
        $this->assertSame(3, AuditLog::whereIn('action', ['created', 'updated', 'deleted'])->count());
    }

    public function test_agreement_status_is_calculated(): void
    {
        $this->actingAsMember(Role::Admin);

        $make = fn (string $end) => Agreement::create([
            'institution' => 'Inst '.$end, 'purpose' => 'x', 'starts_on' => '2025-01-01', 'expires_on' => $end,
        ]);

        $this->assertSame('por_vencer', $make('2026-12-15')->status());
        $this->assertSame('por_vencer', $make('2026-12-30')->status());
        $this->assertSame('vigente', $make('2026-12-31')->status());
        $this->assertSame('vencido', $make('2026-11-29')->status());
        $this->assertSame('por_vencer', $make('2026-11-30')->status());

        $this->get('/personal?pestana=convenios')->assertInertia(fn ($page) => $page
            ->has('agreements', 5)
            ->where('agreements.0.status_label', 'Vencido'));
    }

    public function test_agreement_with_private_document(): void
    {
        Storage::fake('local');
        $this->actingAsMember(Role::Consejo);

        $this->post('/personal/convenios', [
            'institution' => 'Fundación Comunidad Solidaria',
            'purpose' => 'Donativo de despensas',
            'starts_on' => '2025-12-15',
            'expires_on' => '2026-12-15',
            'document' => UploadedFile::fake()->create('convenio.pdf', 100, 'application/pdf'),
        ])->assertSessionHasNoErrors();

        $agreement = Agreement::sole();
        Storage::disk('local')->assertExists($agreement->document_path);
        $this->assertSame('convenio.pdf', $agreement->document_name);

        $this->get("/personal/convenios/{$agreement->id}/documento")->assertOk()->assertDownload('convenio.pdf');
        $this->assertTrue(AuditLog::where('action', 'exported')->exists());

        // Vencimiento anterior al inicio no es válido.
        $this->post("/personal/convenios/{$agreement->id}", [
            'institution' => 'X', 'purpose' => 'Y', 'starts_on' => '2026-01-01', 'expires_on' => '2025-01-01',
        ])->assertSessionHasErrors('expires_on');

        $this->post("/personal/convenios/{$agreement->id}", [
            'institution' => 'Fundación Comunidad Solidaria', 'purpose' => 'Renovado',
            'starts_on' => '2026-12-15', 'expires_on' => '2027-12-15', 'remove_document' => true,
        ])->assertSessionHasNoErrors();
        $this->assertNull($agreement->fresh()->document_path);
        $this->assertSame('vigente', $agreement->fresh()->status());

        $this->actingAsMember(Role::Terapeuta);
        $this->get("/personal/convenios/{$agreement->id}/documento")->assertForbidden();
    }

    public function test_permissions_and_isolation(): void
    {
        $orgB = Organization::factory()->create();
        $this->useOrganization($orgB);
        $foreignEvent = StaffEvent::create(['title' => 'Ajeno', 'date' => '2026-12-10']);
        $foreignAgreement = Agreement::create(['institution' => 'Ajena', 'purpose' => 'x', 'starts_on' => '2026-01-01', 'expires_on' => '2027-01-01', 'document_path' => 'x.pdf']);

        $this->actingAsMember(Role::Comite);
        $this->post('/personal/eventos', ['title' => 'X', 'date' => '2026-12-10'])->assertForbidden();
        $this->post('/personal/convenios', [])->assertForbidden();

        $this->actingAsMember(Role::Admin);
        $this->get('/personal?pestana=eventos')->assertInertia(fn ($page) => $page->has('upcomingEvents', 0));
        $this->get('/personal?pestana=convenios')->assertInertia(fn ($page) => $page->has('agreements', 0));
        $this->put("/personal/eventos/{$foreignEvent->id}", ['title' => 'Y', 'date' => '2026-12-10'])->assertNotFound();
        $this->delete("/personal/eventos/{$foreignEvent->id}")->assertNotFound();
        $this->delete("/personal/convenios/{$foreignAgreement->id}")->assertNotFound();
        $this->get("/personal/convenios/{$foreignAgreement->id}/documento")->assertNotFound();
    }
}
