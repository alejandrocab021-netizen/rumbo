<?php

namespace Tests\Feature\Privacidad;

use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\Organization;
use App\Models\PrivacySetting;
use App\Models\Resident;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PrivacyIndexTest extends TestCase
{
    use PrivacidadTestHelpers, RefreshDatabase;

    public function test_shows_indicators_of_the_center(): void
    {
        $this->actingAsMember(Role::Admin);
        $this->makeNotice('2026-1');

        $complete = Resident::factory()->create();
        $this->giveConsents($complete);
        $partial = Resident::factory()->create();
        $this->giveConsents($partial, ['privacy_notice']);
        $revoked = Resident::factory()->create();
        $this->giveConsents($revoked, ['privacy_notice']);
        $this->giveConsents($revoked, ['sensitive_data'], revoked: true);
        $discharged = Resident::factory()->create(['status' => 'egresado']);
        $this->giveConsents($discharged);

        $this->makeArco(['received_on' => now()->subDays(26)->toDateString()]); // vence pronto
        $this->makeArco(['received_on' => now()->toDateString()]);
        $this->makeArco(['status' => 'attended']);

        Audit::log('viewed', $complete, "consultó el expediente {$complete->folio}");

        $this->get('/privacidad')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('privacidad/index')
                ->where('notice.version', '2026-1')
                ->where('consents.compliant', 1)
                ->where('consents.active', 3)
                ->has('missingConsents', 2)
                ->where('arco.open', 2)
                ->where('arco.due_soon', 1)
                ->has('requests', 3)
                ->where('requests.2.status', 'attended')
                ->where('logs.0.description', "consultó el expediente {$complete->folio}")
                ->where('measures.two_factor.total', 1)
                ->where('measures.processor_contract_signed', false));
    }

    public function test_two_factor_percentage_counts_center_accounts(): void
    {
        $admin = $this->actingAsMember(Role::Admin);
        $org = Organization::find(current_organization()->id);
        $other = User::factory()->create();
        $other->forceFill(['two_factor_secret' => encrypt('x'), 'two_factor_confirmed_at' => now()])->save();
        $org->addMember($other, Role::Terapeuta);

        $this->get('/privacidad')->assertInertia(fn (Assert $page) => $page
            ->where('measures.two_factor.enabled', 1)
            ->where('measures.two_factor.total', 2)
            ->where('measures.two_factor.percent', 50));
    }

    public function test_roles_without_privacy_view_are_forbidden(): void
    {
        $this->actingAsMember(Role::Terapeuta);
        $this->get('/privacidad')->assertForbidden();

        $this->actingAsMember(Role::Voluntario);
        $this->get('/privacidad')->assertForbidden();
    }

    public function test_comite_can_view_but_not_change_measures(): void
    {
        $this->actingAsMember(Role::Comite);

        $this->get('/privacidad')->assertOk();
        $this->put('/privacidad/medidas', ['processor_contract_signed' => true, 'legal_review_done' => true])
            ->assertForbidden();
    }

    public function test_manager_updates_measures_per_center(): void
    {
        $this->actingAsMember(Role::Consejo);

        $this->put('/privacidad/medidas', ['processor_contract_signed' => true, 'legal_review_done' => false])
            ->assertRedirect();

        $this->assertTrue(PrivacySetting::forCurrent()->processor_contract_signed);
        $this->assertFalse(PrivacySetting::forCurrent()->legal_review_done);
        $this->assertTrue(AuditLog::where('action', 'updated')->exists());

        // Otro centro no hereda las casillas.
        $this->actingAsMember(Role::Admin);
        $this->get('/privacidad')->assertInertia(fn (Assert $page) => $page
            ->where('measures.processor_contract_signed', false));
    }

    public function test_does_not_show_data_of_another_center(): void
    {
        $b = Organization::factory()->create();
        $this->useOrganization($b);
        $this->makeNotice('2025-9');
        $this->makeArco();
        Resident::factory()->create();
        Audit::log('viewed', null, 'consultó algo en B');

        $this->actingAsMember(Role::Admin);

        $this->get('/privacidad')->assertInertia(fn (Assert $page) => $page
            ->where('notice', null)
            ->where('consents.active', 0)
            ->where('arco.open', 0)
            ->has('requests', 0)
            ->has('logs', 0)
            ->has('residents', 0));
    }

    public function test_consent_form_pdf_is_prefilled_and_audited(): void
    {
        $this->actingAsMember(Role::Admin);
        $resident = Resident::factory()->create();

        $this->get('/privacidad/consentimiento/formato')->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->get("/privacidad/consentimiento/formato?resident_id={$resident->id}")->assertOk();

        $this->assertTrue(AuditLog::where('action', 'exported')
            ->where('description', "descargó el formato de consentimiento de {$resident->folio}")->exists());
    }

    public function test_consent_form_rejects_resident_of_another_center(): void
    {
        $this->useOrganization(Organization::factory()->create());
        $foreign = Resident::factory()->create();

        $this->actingAsMember(Role::Admin);

        $this->get("/privacidad/consentimiento/formato?resident_id={$foreign->id}")
            ->assertSessionHasErrors('resident_id');
    }

    public function test_dashboard_section_shows_privacy_alerts(): void
    {
        $this->actingAsMember(Role::Admin);
        $this->makeNotice();
        $arco = $this->makeArco(['received_on' => now()->subDays(26)->toDateString()]);
        Resident::factory()->create();

        $this->get('/dashboard')->assertInertia(fn (Assert $page) => $page
            ->where('sections', fn ($sections) => collect($sections)->contains(function ($s) use ($arco) {
                return $s['key'] === 'privacidad'
                    && str_contains($s['data']['alerts'][0]['title'], "Solicitud ARCO {$arco->folio} ")
                    && $s['data']['alerts'][1]['title'] === '1 residente sin consentimientos completos';
            })));
    }

    public function test_dashboard_section_hidden_without_permission(): void
    {
        $this->actingAsMember(Role::Terapeuta);

        $this->get('/dashboard')->assertInertia(fn (Assert $page) => $page
            ->where('sections', fn ($sections) => ! collect($sections)->contains('key', 'privacidad')));
    }
}
