<?php

namespace Tests\Feature\Finanzas;

use App\Models\FinancialMovement;
use App\Models\MonthlyClosure;
use Illuminate\Support\Carbon;

trait FinanzasTestHelpers
{
    protected function freezeToday(): void
    {
        $this->travelTo(Carbon::parse('2026-11-20 10:00:00'));
    }

    /** @param  array<string, mixed>  $overrides */
    protected function movement(array $overrides = []): FinancialMovement
    {
        return FinancialMovement::create([
            'type' => 'ingreso',
            'amount' => 1000,
            'date' => '2026-11-10',
            'category' => 'donativos',
            'concept' => 'Donativo de prueba',
            'voucher_type' => 'sin_comprobante',
            ...$overrides,
        ]);
    }

    protected function closeMonth(int $year, int $month): MonthlyClosure
    {
        return MonthlyClosure::create([
            'year' => $year,
            'month' => $month,
            'pdf_hash' => str_repeat('a', 64),
            'closed_at' => now(),
        ]);
    }

    /** @param  array<string, mixed>  $overrides */
    protected function validMovementPayload(array $overrides = []): array
    {
        return [
            'type' => 'ingreso',
            'amount' => '2000',
            'date' => '2026-11-18',
            'category' => 'donativos',
            'concept' => 'Donativo para la atención de residentes',
            'party' => 'Fundación Mar Azul',
            'voucher_type' => 'recibo',
            'issue_receipt' => true,
            ...$overrides,
        ];
    }
}
