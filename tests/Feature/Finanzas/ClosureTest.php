<?php

namespace Tests\Feature\Finanzas;

use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\FinancialMovement;
use App\Models\MonthlyClosure;
use App\Models\Organization;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Laravel\Fortify\Contracts\TwoFactorAuthenticationProvider;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class ClosureTest extends TestCase
{
    use FinanzasTestHelpers, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->freezeToday();
    }

    private function closeOctober(): MonthlyClosure
    {
        $this->post('/finanzas/cierres', ['month' => '2026-10'])->assertSessionHasNoErrors();

        return MonthlyClosure::where('year', 2026)->where('month', 10)->firstOrFail();
    }

    public function test_finance_closes_a_month_with_pdf_and_hash(): void
    {
        $user = $this->actingAsMember(Role::Administrativo);
        $this->movement(['date' => '2026-10-05', 'amount' => 25000]);
        $this->movement(['date' => '2026-10-06', 'type' => 'egreso', 'category' => 'alimentos', 'amount' => 7000]);
        $this->movement(['date' => '2026-10-07', 'amount' => 999, 'cancelled_at' => now(), 'cancel_reason' => 'Duplicado']);
        $this->movement(['date' => '2026-11-02', 'amount' => 1]);

        $closure = $this->closeOctober();

        $this->assertSame('25000.00', $closure->total_income);
        $this->assertSame('7000.00', $closure->total_expense);
        $this->assertSame(2, $closure->movements_count);
        $this->assertEquals(25000, $closure->totals_by_category['donativos']);
        $this->assertSame($user->id, $closure->closed_by);
        Storage::disk('local')->assertExists($closure->pdf_path);
        $this->assertSame(hash('sha256', Storage::disk('local')->get($closure->pdf_path)), $closure->pdf_hash);
        $this->assertTrue(AuditLog::where('action', 'closed')->exists());

        $this->get("/finanzas/cierres/{$closure->id}")->assertOk()
            ->assertInertia(fn ($page) => $page->component('finanzas/cierre')->where('closure.awaiting_signature', true));
        $this->get("/finanzas/cierres/{$closure->id}/pdf")->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertTrue(AuditLog::where('action', 'exported')->where('subject_id', $closure->id)->exists());

        // No se cierra dos veces ni un mes futuro.
        $this->post('/finanzas/cierres', ['month' => '2026-10'])->assertSessionHasErrors('month');
        $this->post('/finanzas/cierres', ['month' => '2026-12'])->assertSessionHasErrors('month');
        $this->assertSame(1, MonthlyClosure::count());
    }

    public function test_only_finance_managers_close_months(): void
    {
        $this->actingAsMember(Role::Comite);
        $this->post('/finanzas/cierres', ['month' => '2026-10'])->assertForbidden();

        $this->actingAsMember(Role::Terapeuta);
        $this->get('/finanzas/cierres')->assertForbidden();
        $this->assertSame(0, MonthlyClosure::count());
    }

    public function test_committee_signs_with_password(): void
    {
        $this->actingAsMember(Role::Administrativo);
        $org = current_organization();
        $closure = $this->closeOctober();

        $comite = $this->actingAsMember(Role::Comite, $org);
        $this->get("/finanzas/cierres/{$closure->id}")->assertInertia(fn ($page) => $page->where('canSign', true)->where('needsTwoFactorCode', false));

        $this->post("/finanzas/cierres/{$closure->id}/firmar", ['password' => 'incorrecta'])->assertSessionHasErrors('password');
        $this->assertNull($closure->fresh()->signed_at);

        $this->post("/finanzas/cierres/{$closure->id}/firmar", ['password' => 'password'], ['REMOTE_ADDR' => '10.0.0.7'])
            ->assertSessionHasNoErrors();

        $closure->refresh();
        $this->assertSame($comite->id, $closure->signed_by);
        $this->assertNotNull($closure->signed_at);
        $this->assertSame('10.0.0.7', $closure->signed_ip);
        $this->assertSame($closure->pdf_hash, $closure->signed_hash);
        $this->assertTrue(AuditLog::where('action', 'signed')->where('subject_id', $closure->id)->exists());

        $this->post("/finanzas/cierres/{$closure->id}/firmar", ['password' => 'password'])->assertSessionHasErrors('password');
    }

    public function test_committee_with_two_factor_must_give_a_valid_code(): void
    {
        $this->actingAsMember(Role::Administrativo);
        $org = current_organization();
        $closure = $this->closeOctober();

        $comite = $this->actingAsMember(Role::Comite, $org);
        $secret = app(TwoFactorAuthenticationProvider::class)->generateSecretKey();
        $comite->forceFill(['two_factor_secret' => encrypt($secret), 'two_factor_confirmed_at' => now()])->save();

        $this->post("/finanzas/cierres/{$closure->id}/firmar", ['password' => 'password'])->assertSessionHasErrors('code');
        $this->post("/finanzas/cierres/{$closure->id}/firmar", ['password' => 'password', 'code' => '000000'])->assertSessionHasErrors('code');
        $this->assertNull($closure->fresh()->signed_at);

        $code = app(Google2FA::class)->getCurrentOtp($secret);
        $this->post("/finanzas/cierres/{$closure->id}/firmar", ['password' => 'password', 'code' => $code])->assertSessionHasNoErrors();
        $this->assertNotNull($closure->fresh()->signed_at);
    }

    public function test_signature_is_refused_if_the_pdf_was_altered(): void
    {
        $this->actingAsMember(Role::Administrativo);
        $org = current_organization();
        $closure = $this->closeOctober();
        Storage::disk('local')->put($closure->pdf_path, 'alterado');

        $this->actingAsMember(Role::Comite, $org);
        $this->post("/finanzas/cierres/{$closure->id}/firmar", ['password' => 'password'])->assertSessionHasErrors('password');
        $this->assertNull($closure->fresh()->signed_at);
    }

    public function test_roles_without_review_permission_cannot_sign(): void
    {
        $this->actingAsMember(Role::Administrativo);
        $org = current_organization();
        $closure = $this->closeOctober();

        $this->post("/finanzas/cierres/{$closure->id}/firmar", ['password' => 'password'])->assertForbidden();

        $this->actingAsMember(Role::Consejo, $org);
        $this->post("/finanzas/cierres/{$closure->id}/firmar", ['password' => 'password'])->assertForbidden();
        $this->assertNull($closure->fresh()->signed_at);
    }

    public function test_without_committee_module_no_signature_is_required(): void
    {
        $this->actingAsMember(Role::Admin);
        $org = current_organization();
        $org->update(['modules' => ['residencia' => true, 'finanzas' => true, 'personal' => true, 'comite' => false]]);
        $closure = $this->closeOctober();

        $this->get('/finanzas')->assertInertia(fn ($page) => $page->has('pendingClosures', 0));
        $this->get("/finanzas/cierres/{$closure->id}")->assertInertia(fn ($page) => $page
            ->where('closure.awaiting_signature', false)->where('canSign', false));
        $this->post("/finanzas/cierres/{$closure->id}/firmar", ['password' => 'password'])->assertNotFound();
    }

    public function test_pending_signature_warning_and_dashboard_alert(): void
    {
        $this->actingAsMember(Role::Administrativo);
        $org = current_organization();
        $this->movement(['amount' => 48500]);
        $closure = $this->closeOctober();

        $this->get('/finanzas?mes=2026-11')->assertInertia(fn ($page) => $page
            ->where('pendingClosures.0.id', $closure->id)
            ->where('pendingClosures.0.label', 'Octubre 2026'));

        $this->get('/dashboard')->assertInertia(fn ($page) => $page
            ->where('sections', fn ($sections) => collect($sections)->contains(fn ($s) => $s['key'] === 'finanzas'
                && $s['data']['income'] == 48500
                && $s['data']['pending_closures'][0]['title'] === 'Cierre de octubre sin firma del Comité')));

        // Sin finance.view no aparece la sección.
        $this->actingAsMember(Role::Terapeuta, $org);
        $this->get('/dashboard')->assertInertia(fn ($page) => $page
            ->where('sections', fn ($sections) => ! collect($sections)->contains(fn ($s) => $s['key'] === 'finanzas')));
    }

    public function test_closures_are_isolated_between_centers(): void
    {
        $this->actingAsMember(Role::Administrativo);
        $closure = $this->closeOctober();

        $this->actingAsMember(Role::Comite, Organization::factory()->create());
        $this->get('/finanzas/cierres')->assertInertia(fn ($page) => $page->has('closures', 0));
        $this->get("/finanzas/cierres/{$closure->id}")->assertNotFound();
        $this->get("/finanzas/cierres/{$closure->id}/pdf")->assertNotFound();
        $this->post("/finanzas/cierres/{$closure->id}/firmar", ['password' => 'password'])->assertNotFound();

        // Y el mes cerrado de A no bloquea al centro B.
        $this->actingAsMember(Role::Administrativo);
        $this->post('/finanzas/movimientos', $this->validMovementPayload(['date' => '2026-10-10']))->assertSessionHasNoErrors();
        $this->assertSame(1, FinancialMovement::count());
    }
}
