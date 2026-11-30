<?php

namespace Tests\Feature\Finanzas;

use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\FinancialMovement;
use App\Models\Organization;
use App\Models\Receipt;
use App\Models\Resident;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MovementTest extends TestCase
{
    use FinanzasTestHelpers, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->freezeToday();
    }

    public function test_finance_page_shows_the_month_summary(): void
    {
        $this->actingAsMember(Role::Administrativo);
        $this->movement(['amount' => 10000]);
        $this->movement(['type' => 'egreso', 'category' => 'alimentos', 'amount' => 1850, 'concept' => 'Despensa semanal']);
        $this->movement(['amount' => 500, 'cancelled_at' => now(), 'cancel_reason' => 'Duplicado']);

        $this->get('/finanzas?mes=2026-11')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('finanzas/index')
                ->where('summary.income', 10000)
                ->where('summary.expense', 1850)
                ->where('summary.balance', 8150)
                ->where('summary.count', 2)
                ->has('movements', 3)
                ->where('month.closed', false));
    }

    public function test_income_with_simple_receipt_uses_the_center_start_folio(): void
    {
        $this->actingAsMember(Role::Administrativo);
        current_organization()->update(['receipt_start_folio' => 42, 'receipt_legend' => 'No es comprobante fiscal.']);

        $this->post('/finanzas/movimientos', $this->validMovementPayload())
            ->assertRedirect('/finanzas?mes=2026-11')
            ->assertSessionHasNoErrors();

        $receipt = Receipt::sole();
        $this->assertSame(42, $receipt->folio);
        $this->assertSame('0042', $receipt->formattedFolio());
        $this->assertSame('DOS MIL PESOS 00/100 M.N.', $receipt->amount_words);
        $this->assertSame('Fundación Mar Azul', $receipt->received_from);
        $this->assertSame('No es comprobante fiscal.', $receipt->legend);

        $movement = FinancialMovement::sole();
        $this->assertSame($receipt->id, $movement->receipt_id);
        $this->assertSame('recibo', $movement->voucher_type);

        $this->post('/finanzas/movimientos', $this->validMovementPayload(['amount' => '150.5']));
        $this->assertSame([42, 43], Receipt::orderBy('folio')->pluck('folio')->all());
        $this->assertTrue(AuditLog::where('action', 'issued')->exists());
    }

    public function test_receipt_requires_the_donor_name(): void
    {
        $this->actingAsMember(Role::Administrativo);

        $this->post('/finanzas/movimientos', $this->validMovementPayload(['party' => '']))
            ->assertSessionHasErrors('party');

        $this->assertSame(0, Receipt::count());
        $this->assertSame(0, FinancialMovement::count());
    }

    public function test_expense_never_issues_receipts_and_validates_categories(): void
    {
        $this->actingAsMember(Role::Consejo);

        $this->post('/finanzas/movimientos', $this->validMovementPayload([
            'type' => 'egreso', 'category' => 'alimentos', 'voucher_type' => 'factura', 'party' => 'Abarrotes López',
        ]))->assertSessionHasNoErrors();

        $this->assertSame(0, Receipt::count());
        $this->assertSame('egreso', FinancialMovement::sole()->type);

        // Categoría de ingreso en un egreso, monto cero y fecha futura
        $this->post('/finanzas/movimientos', $this->validMovementPayload([
            'type' => 'egreso', 'category' => 'donativos', 'amount' => '0', 'date' => '2026-12-05',
        ]))->assertSessionHasErrors(['category', 'amount', 'date']);
    }

    public function test_closed_months_reject_new_edited_and_cancelled_movements(): void
    {
        $this->actingAsMember(Role::Administrativo);
        $old = $this->movement(['date' => '2026-10-15']);
        $this->closeMonth(2026, 10);

        $this->post('/finanzas/movimientos', $this->validMovementPayload(['date' => '2026-10-30']))
            ->assertSessionHasErrors('date');
        $this->assertSame(1, FinancialMovement::count());

        $this->get("/finanzas/movimientos/{$old->id}/editar")->assertForbidden();
        $this->put("/finanzas/movimientos/{$old->id}", $this->validMovementPayload(['date' => '2026-10-15', 'issue_receipt' => false]))
            ->assertSessionHasErrors('date');
        $this->post("/finanzas/movimientos/{$old->id}/cancelar", ['reason' => 'Error de captura'])
            ->assertSessionHasErrors('reason');
        $this->assertNull($old->fresh()->cancelled_at);

        // Un movimiento abierto tampoco se puede mover a un mes cerrado.
        $open = $this->movement();
        $this->put("/finanzas/movimientos/{$open->id}", $this->validMovementPayload(['date' => '2026-10-15', 'issue_receipt' => false]))
            ->assertSessionHasErrors('date');
    }

    public function test_movements_can_be_edited_while_the_month_is_open(): void
    {
        $this->actingAsMember(Role::Administrativo);
        $m = $this->movement(['type' => 'egreso', 'category' => 'servicios', 'amount' => 3500, 'concept' => 'Agua y luz']);

        $this->get("/finanzas/movimientos/{$m->id}/editar")->assertOk();
        $this->put("/finanzas/movimientos/{$m->id}", [
            'type' => 'egreso', 'amount' => '3600', 'date' => '2026-11-12', 'category' => 'servicios',
            'concept' => 'Agua, luz y gas', 'voucher_type' => 'factura',
        ])->assertSessionHasNoErrors();

        $this->assertSame('3600.00', $m->fresh()->amount);
        $this->assertTrue(AuditLog::where('action', 'updated')->exists());
    }

    public function test_movements_with_receipt_lock_amount(): void
    {
        $this->actingAsMember(Role::Administrativo);
        $this->post('/finanzas/movimientos', $this->validMovementPayload());
        $m = FinancialMovement::sole();

        $this->put("/finanzas/movimientos/{$m->id}", $this->validMovementPayload(['amount' => '2500']))
            ->assertSessionHasErrors('amount');

        // Cambiar solo la categoría sí se permite.
        $this->put("/finanzas/movimientos/{$m->id}", $this->validMovementPayload(['category' => 'aportaciones']))
            ->assertSessionHasNoErrors();
        $this->assertSame('aportaciones', $m->fresh()->category);
    }

    public function test_cancelling_a_movement_keeps_it_and_cancels_its_receipt(): void
    {
        $this->actingAsMember(Role::Administrativo);
        $this->post('/finanzas/movimientos', $this->validMovementPayload());
        $m = FinancialMovement::sole();

        $this->post("/finanzas/movimientos/{$m->id}/cancelar", ['reason' => ''])->assertSessionHasErrors('reason');
        $this->post("/finanzas/movimientos/{$m->id}/cancelar", ['reason' => 'Se registró dos veces'])->assertSessionHasNoErrors();

        $m->refresh();
        $this->assertNotNull($m->cancelled_at);
        $this->assertSame('Se registró dos veces', $m->cancel_reason);
        $this->assertTrue($m->receipt->isCancelled());
        $this->assertSame(1, FinancialMovement::count());
        $this->assertSame(2, AuditLog::where('action', 'cancelled')->count());
    }

    public function test_resident_must_belong_to_the_current_center(): void
    {
        $this->actingAsMember(Role::Administrativo);
        $mine = Resident::factory()->create();
        $mineOrg = current_organization();

        $other = $this->useOrganization(Organization::factory()->create());
        $foreign = Resident::factory()->create();
        $this->useOrganization($mineOrg);

        $this->post('/finanzas/movimientos', $this->validMovementPayload(['category' => 'cuotas', 'resident_id' => $foreign->id]))
            ->assertSessionHasErrors('resident_id');

        $this->post('/finanzas/movimientos', $this->validMovementPayload(['category' => 'cuotas', 'resident_id' => $mine->id]))
            ->assertSessionHasNoErrors();
        $this->assertSame($mine->id, FinancialMovement::sole()->resident_id);
        $this->assertNotNull($other);
    }

    public function test_attachments_are_private_and_downloaded_with_permission(): void
    {
        Storage::fake('local');
        $user = $this->actingAsMember(Role::Administrativo);
        $org = current_organization();

        $this->post('/finanzas/movimientos', $this->validMovementPayload([
            'type' => 'egreso', 'category' => 'medicamentos', 'voucher_type' => 'factura', 'issue_receipt' => false,
            'attachment' => UploadedFile::fake()->create('factura.pdf', 120, 'application/pdf'),
        ]))->assertSessionHasNoErrors();

        $m = FinancialMovement::sole();
        Storage::disk('local')->assertExists($m->attachment_path);
        $this->assertSame('factura.pdf', $m->attachment_name);

        $this->get("/finanzas/movimientos/{$m->id}/comprobante")->assertOk()->assertDownload('factura.pdf');

        $this->actingAsMember(Role::Terapeuta, $org);
        $this->get("/finanzas/movimientos/{$m->id}/comprobante")->assertForbidden();
        $this->assertNotNull($user);
    }

    public function test_roles_without_permission_get_403(): void
    {
        $this->actingAsMember(Role::Terapeuta);
        $this->get('/finanzas')->assertForbidden();
        $this->get('/finanzas/exportar')->assertForbidden();

        $this->actingAsMember(Role::Voluntario);
        $this->get('/finanzas')->assertForbidden();

        // El Comité ve, pero no registra movimientos.
        $this->actingAsMember(Role::Comite);
        $this->get('/finanzas')->assertOk();
        $this->get('/finanzas/movimientos/nuevo')->assertForbidden();
        $this->post('/finanzas/movimientos', $this->validMovementPayload())->assertForbidden();
        $this->assertSame(0, FinancialMovement::count());
    }

    public function test_centers_cannot_see_each_others_movements(): void
    {
        $this->actingAsMember(Role::Admin);
        $orgA = current_organization();

        $this->useOrganization($orgB = Organization::factory()->create());
        $foreign = $this->movement(['concept' => 'Movimiento del centro B', 'attachment_path' => 'x.pdf']);

        $this->useOrganization($orgA);
        $this->get('/finanzas?mes=2026-11')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->has('movements', 0)->where('summary.income', 0));

        $this->get("/finanzas/movimientos/{$foreign->id}/editar")->assertNotFound();
        $this->put("/finanzas/movimientos/{$foreign->id}", $this->validMovementPayload())->assertNotFound();
        $this->post("/finanzas/movimientos/{$foreign->id}/cancelar", ['reason' => 'No es mío'])->assertNotFound();
        $this->get("/finanzas/movimientos/{$foreign->id}/comprobante")->assertNotFound();
        $this->assertNotNull($orgB);
    }

    public function test_module_disabled_returns_404(): void
    {
        $this->actingAsMember(Role::Admin);
        current_organization()->update(['modules' => ['residencia' => true, 'finanzas' => false, 'personal' => true, 'comite' => true]]);

        $this->get('/finanzas')->assertNotFound();
        $this->post('/finanzas/movimientos', $this->validMovementPayload())->assertNotFound();
    }

    public function test_month_can_be_exported_to_csv(): void
    {
        $this->actingAsMember(Role::Consejo);
        $this->movement(['concept' => 'Donativo de empresa local', 'amount' => 10000]);
        $this->movement(['type' => 'egreso', 'category' => 'nomina', 'concept' => 'Quincena del personal', 'amount' => 9000]);
        $this->movement(['date' => '2026-10-02', 'concept' => 'Otro mes']);

        $response = $this->get('/finanzas/exportar?mes=2026-11');
        $response->assertOk()->assertDownload('movimientos-2026-11.csv');
        $csv = $response->streamedContent();

        $this->assertStringContainsString('Donativo de empresa local', $csv);
        $this->assertStringContainsString('-9000.00', $csv);
        $this->assertStringContainsString('Categoría', $csv);
        $this->assertStringNotContainsString('Otro mes', $csv);
        $this->assertTrue(AuditLog::where('action', 'exported')->exists());
    }
}
