<?php

namespace Tests\Feature\Finanzas;

use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\Organization;
use App\Models\Receipt;
use App\Support\Finanzas\MontoEnLetras;
use App\Support\Finanzas\PdfBranding;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReceiptTest extends TestCase
{
    use FinanzasTestHelpers, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->freezeToday();
    }

    private function issueReceipt(array $overrides = []): Receipt
    {
        $this->post('/finanzas/movimientos', $this->validMovementPayload($overrides))->assertSessionHasNoErrors();

        return Receipt::orderByDesc('id')->firstOrFail();
    }

    public function test_amounts_are_written_in_spanish_words(): void
    {
        $this->assertSame('DOS MIL PESOS 00/100 M.N.', MontoEnLetras::pesos(2000));
        $this->assertSame('UN PESO 00/100 M.N.', MontoEnLetras::pesos(1));
        $this->assertSame('VEINTIÚN PESOS 00/100 M.N.', MontoEnLetras::pesos(21));
        $this->assertSame('CIEN PESOS 00/100 M.N.', MontoEnLetras::pesos(100));
        $this->assertSame('CIENTO UN PESOS 50/100 M.N.', MontoEnLetras::pesos('101.50'));
        $this->assertSame('MIL QUINIENTOS PESOS 00/100 M.N.', MontoEnLetras::pesos(1500));
        $this->assertSame('VEINTIÚN MIL TRESCIENTOS CUARENTA Y CINCO PESOS 99/100 M.N.', MontoEnLetras::pesos(21345.99));
        $this->assertSame('CIEN MIL PESOS 00/100 M.N.', MontoEnLetras::pesos(100000));
        $this->assertSame('UN MILLÓN DE PESOS 00/100 M.N.', MontoEnLetras::pesos(1000000));
        $this->assertSame('DOS MILLONES QUINIENTOS MIL PESOS 00/100 M.N.', MontoEnLetras::pesos(2500000));
        $this->assertSame('SETECIENTOS SETENTA Y UN PESOS 10/100 M.N.', MontoEnLetras::pesos(771.1));
        $this->assertSame('QUINIENTOS DIECISÉIS PESOS 00/100 M.N.', MontoEnLetras::pesos(516));
    }

    public function test_receipt_pdf_is_downloaded_and_audited(): void
    {
        $this->actingAsMember(Role::Administrativo);
        $receipt = $this->issueReceipt();

        $this->get("/finanzas/recibos/{$receipt->id}/pdf")
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->assertTrue(AuditLog::where('action', 'exported')->where('subject_id', $receipt->id)->exists());

        $this->get('/finanzas/recibos')->assertOk()->assertInertia(fn ($page) => $page
            ->component('finanzas/recibos')
            ->where('receipts.data.0.folio', '0001')
            ->where('receipts.data.0.amount_words', 'DOS MIL PESOS 00/100 M.N.'));
    }

    public function test_receipts_are_cancelled_never_deleted_and_the_pdf_says_cancelled(): void
    {
        $user = $this->actingAsMember(Role::Administrativo);
        $receipt = $this->issueReceipt();

        $this->post("/finanzas/recibos/{$receipt->id}/cancelar", ['reason' => 'x'])->assertSessionHasErrors('reason');
        $this->post("/finanzas/recibos/{$receipt->id}/cancelar", ['reason' => 'Nombre del donante equivocado'])
            ->assertSessionHasNoErrors();

        $receipt->refresh();
        $this->assertTrue($receipt->isCancelled());
        $this->assertSame($user->id, $receipt->cancelled_by);
        $this->assertSame('Nombre del donante equivocado', $receipt->cancel_reason);
        $this->assertSame(1, Receipt::count());
        $this->assertTrue(AuditLog::where('action', 'cancelled')->where('subject_id', $receipt->id)->exists());

        $html = view('pdf.recibo', ['receipt' => $receipt, 'org' => PdfBranding::for(current_organization())])->render();
        $this->assertStringContainsString('CANCELADO', $html);
        $this->assertStringContainsString('Nombre del donante equivocado', $html);

        // No se puede cancelar dos veces y el siguiente folio no reutiliza el cancelado.
        $this->post("/finanzas/recibos/{$receipt->id}/cancelar", ['reason' => 'Otra vez'])->assertSessionHasErrors('reason');
        $this->assertSame(2, $this->issueReceipt()->folio);
    }

    public function test_receipt_pdf_shows_center_data(): void
    {
        $this->actingAsMember(Role::Administrativo);
        current_organization()->update(['legal_name' => 'Hogar Nueva Luz, A.C.', 'rfc' => 'HNL010101AB1']);
        $receipt = $this->issueReceipt();

        $html = view('pdf.recibo', ['receipt' => $receipt, 'org' => PdfBranding::for(current_organization()->fresh())])->render();
        $this->assertStringContainsString('Hogar Nueva Luz, A.C.', $html);
        $this->assertStringContainsString('HNL010101AB1', $html);
        $this->assertStringContainsString('No. 0001', $html);
        $this->assertStringNotContainsString('CANCELADO', $html);
    }

    public function test_permissions_and_isolation_for_receipts(): void
    {
        $this->actingAsMember(Role::Administrativo);
        $orgA = current_organization();
        $mine = $this->issueReceipt();

        $this->actingAsMember(Role::Comite, $orgA);
        $this->get("/finanzas/recibos/{$mine->id}/pdf")->assertOk();
        $this->post("/finanzas/recibos/{$mine->id}/cancelar", ['reason' => 'Sin permiso'])->assertForbidden();

        $this->actingAsMember(Role::Terapeuta, $orgA);
        $this->get('/finanzas/recibos')->assertForbidden();
        $this->get("/finanzas/recibos/{$mine->id}/pdf")->assertForbidden();

        // Centro B no ve los recibos del A.
        $this->actingAsMember(Role::Admin, Organization::factory()->create());
        $this->get("/finanzas/recibos/{$mine->id}/pdf")->assertNotFound();
        $this->post("/finanzas/recibos/{$mine->id}/cancelar", ['reason' => 'No es mío'])->assertNotFound();
        $this->get('/finanzas/recibos')->assertInertia(fn ($page) => $page->has('receipts.data', 0));
    }
}
