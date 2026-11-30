<?php

namespace Tests\Feature\Privacidad;

use App\Enums\Role;
use App\Models\ArcoRequest;
use App\Models\AuditLog;
use App\Models\Consent;
use App\Models\Organization;
use App\Models\Resident;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ArcoRequestTest extends TestCase
{
    use PrivacidadTestHelpers, RefreshDatabase;

    /** @return array<string, mixed> */
    private function payload(array $overrides = []): array
    {
        return $overrides + [
            'right' => 'access',
            'holder_type' => 'resident',
            'resident_id' => null,
            'holder_name' => '',
            'channel' => 'in_person',
            'received_on' => '2026-12-01',
            'assigned_to' => auth()->id(),
            'description' => 'Solicita copia de su expediente.',
            'identity_verified' => true,
        ];
    }

    protected function setUp(): void
    {
        parent::setUp();
        Date::setTestNow('2026-12-03 10:00:00');
    }

    public function test_registers_a_request_with_folio_and_deadline(): void
    {
        $this->actingAsMember(Role::Admin);
        $resident = Resident::factory()->create();

        $this->get('/privacidad/arco/nueva')->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('privacidad/arco/create')->has('residents', 1));

        $this->post('/privacidad/arco', $this->payload(['resident_id' => $resident->id]))
            ->assertRedirect();

        $arco = ArcoRequest::sole();
        $this->assertSame('A-001', $arco->folio);
        $this->assertSame('2026-12-29', $arco->due_on->toDateString());
        $this->assertSame('received', $arco->status);
        $this->assertSame($resident->id, $arco->resident_id);
        $this->assertTrue(AuditLog::where('action', 'created')->where('subject_id', $arco->id)->exists());

        $this->post('/privacidad/arco', $this->payload(['holder_type' => 'donor', 'holder_name' => 'Fundación Amigos']))
            ->assertRedirect();
        $this->assertSame('A-002', ArcoRequest::latest('id')->first()->folio);
        $this->assertSame('Fundación Amigos', ArcoRequest::latest('id')->first()->holderLabel());
    }

    public function test_identity_and_description_are_required(): void
    {
        $this->actingAsMember(Role::Admin);

        $this->post('/privacidad/arco', $this->payload([
            'holder_type' => 'volunteer',
            'holder_name' => 'Pedro',
            'identity_verified' => false,
            'description' => '',
        ]))->assertSessionHasErrors(['identity_verified', 'description']);

        $this->post('/privacidad/arco', $this->payload(['holder_type' => 'resident']))
            ->assertSessionHasErrors('resident_id');

        $this->post('/privacidad/arco', $this->payload(['holder_type' => 'other', 'holder_name' => '']))
            ->assertSessionHasErrors('holder_name');

        $this->post('/privacidad/arco', $this->payload(['holder_type' => 'other', 'holder_name' => 'X', 'received_on' => '2026-12-10']))
            ->assertSessionHasErrors('received_on');

        $this->assertSame(0, ArcoRequest::count());
    }

    public function test_resident_and_assignee_must_belong_to_the_center(): void
    {
        $this->useOrganization(Organization::factory()->create());
        $foreignResident = Resident::factory()->create();
        $foreignUser = User::factory()->create();

        $this->actingAsMember(Role::Admin);

        $this->post('/privacidad/arco', $this->payload(['resident_id' => $foreignResident->id]))
            ->assertSessionHasErrors('resident_id');

        $this->post('/privacidad/arco', $this->payload([
            'holder_type' => 'other', 'holder_name' => 'X', 'assigned_to' => $foreignUser->id,
        ]))->assertSessionHasErrors('assigned_to');
    }

    public function test_only_privacy_managers_register_requests(): void
    {
        $this->actingAsMember(Role::Comite);
        $this->get('/privacidad/arco/nueva')->assertForbidden();
        $this->post('/privacidad/arco', $this->payload(['holder_type' => 'other', 'holder_name' => 'X']))->assertForbidden();

        $this->actingAsMember(Role::Administrativo);
        $this->get('/privacidad/arco/nueva')->assertForbidden();
    }

    public function test_show_is_audited_and_isolated_by_center(): void
    {
        $this->useOrganization(Organization::factory()->create());
        $foreign = $this->makeArco();

        $this->actingAsMember(Role::Comite);
        $mine = $this->makeArco();

        $this->get("/privacidad/arco/{$mine->id}")->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('privacidad/arco/show')
                ->where('request.folio', $mine->folio)
                ->where('request.description', 'Solicita copia de sus datos.'));
        $this->assertTrue(AuditLog::where('action', 'viewed')->where('subject_id', $mine->id)->exists());

        $this->get("/privacidad/arco/{$foreign->id}")->assertNotFound();

        $this->actingAsMember(Role::Admin);
        $this->put("/privacidad/arco/{$foreign->id}", ['status' => 'in_process'])->assertNotFound();
    }

    public function test_description_is_encrypted_at_rest(): void
    {
        $this->actingAsMember(Role::Admin);
        $arco = $this->makeArco(['description' => 'Dato delicado']);

        $raw = DB::table('arco_requests')->where('id', $arco->id)->value('description');
        $this->assertNotSame('Dato delicado', $raw);
    }

    public function test_status_changes_and_response(): void
    {
        $this->actingAsMember(Role::Admin);
        $arco = $this->makeArco(['received_on' => '2026-12-01']);

        $this->put("/privacidad/arco/{$arco->id}", ['status' => 'in_process'])->assertSessionHasNoErrors();
        $this->assertSame('in_process', $arco->fresh()->status);

        $this->put("/privacidad/arco/{$arco->id}", ['status' => 'attended'])
            ->assertSessionHasErrors(['response', 'responded_on']);

        $this->put("/privacidad/arco/{$arco->id}", [
            'status' => 'attended', 'response' => 'Se entregó copia del expediente.', 'responded_on' => '2026-12-03',
        ])->assertSessionHasNoErrors();

        $fresh = $arco->fresh();
        $this->assertSame('attended', $fresh->status);
        $this->assertSame('2026-12-03', $fresh->responded_on->toDateString());
        $this->assertFalse($fresh->isOpen());
        $this->assertSame(2, AuditLog::where('action', 'status_changed')->where('subject_id', $arco->id)->count());

        $this->actingAsMember(Role::Comite, Organization::find($arco->organization_id));
        $this->put("/privacidad/arco/{$arco->id}", ['status' => 'rejected'])->assertForbidden();
    }

    public function test_revocation_marks_resident_consent_as_revoked(): void
    {
        $this->actingAsMember(Role::Admin);
        $resident = Resident::factory()->create();
        $this->giveConsents($resident, ['privacy_notice', 'sensitive_data', 'voluntary_purposes']);

        $arco = $this->makeArco([
            'right' => 'revocation', 'holder_type' => 'resident', 'resident_id' => $resident->id, 'holder_name' => null,
        ]);

        $this->post("/privacidad/arco/{$arco->id}/revocar-consentimiento", ['type' => 'voluntary_purposes'])
            ->assertSessionHasNoErrors();

        $consent = Consent::where('resident_id', $resident->id)->where('type', 'voluntary_purposes')->first();
        $this->assertNotNull($consent->revoked_at);
        $this->assertNull(Consent::where('resident_id', $resident->id)->where('type', 'privacy_notice')->value('revoked_at'));
        $this->assertSame('voluntary_purposes', $arco->fresh()->revoked_consent_type);
        $this->assertTrue(AuditLog::where('action', 'revoked')->exists());

        // Ya no hay consentimiento vigente de ese tipo.
        $this->post("/privacidad/arco/{$arco->id}/revocar-consentimiento", ['type' => 'voluntary_purposes'])
            ->assertSessionHasErrors('type');
    }

    public function test_revocation_only_applies_to_revocation_requests_of_residents(): void
    {
        $this->actingAsMember(Role::Admin);
        $resident = Resident::factory()->create();
        $this->giveConsents($resident);
        $access = $this->makeArco(['holder_type' => 'resident', 'resident_id' => $resident->id, 'holder_name' => null]);
        $donor = $this->makeArco(['right' => 'revocation', 'holder_type' => 'donor']);

        $this->post("/privacidad/arco/{$access->id}/revocar-consentimiento", ['type' => 'privacy_notice'])->assertStatus(422);
        $this->post("/privacidad/arco/{$donor->id}/revocar-consentimiento", ['type' => 'privacy_notice'])->assertStatus(422);
        $this->assertSame(0, Consent::whereNotNull('revoked_at')->count());
    }

    public function test_due_soon_scope_and_labels(): void
    {
        $this->actingAsMember(Role::Admin);
        // Recibida el 5 nov → vence el 3 dic (hoy).
        $today = $this->makeArco(['received_on' => '2026-11-05']);
        $later = $this->makeArco(['received_on' => '2026-12-02']);
        $closed = $this->makeArco(['received_on' => '2026-11-05', 'status' => 'attended']);

        $this->assertSame('2026-12-03', $today->due_on->toDateString());
        $this->assertSame('vence hoy', $today->dueLabel());
        $this->assertSame([$today->id], ArcoRequest::dueSoon(3)->pluck('id')->all());
        $this->assertNotNull($later);
        $this->assertNotNull($closed);
    }
}
