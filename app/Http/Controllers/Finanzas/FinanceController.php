<?php

namespace App\Http\Controllers\Finanzas;

use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Models\FinancialMovement;
use App\Models\MonthlyClosure;
use App\Models\Receipt;
use App\Support\Audit;
use App\Support\Finanzas\MonthSummary;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Pantalla principal de Finanzas y exportación del mes a CSV. */
class FinanceController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize(Permission::FinanceView->value);

        [$year, $month] = MonthSummary::parseMonth($request->query('mes'));
        $summary = new MonthSummary($year, $month);
        $closure = MonthlyClosure::with(['closer', 'signer'])->where('year', $year)->where('month', $month)->first();

        $movements = FinancialMovement::with(['resident', 'receipt'])
            ->inMonth($year, $month)
            ->orderByDesc('date')->orderByDesc('id')
            ->get()
            ->map->toListArray();

        $pending = MonthlyClosure::whereNull('signed_at')
            ->orderByDesc('year')->orderByDesc('month')
            ->get()
            ->filter->awaitingSignature()
            ->map(fn (MonthlyClosure $c) => ['id' => $c->id, 'label' => $c->label()])
            ->values();

        $lastReceipt = Receipt::with('canceller')->orderByDesc('folio')->first();

        $now = now();
        $isFuture = $summary->start()->greaterThan($now->copy()->startOfMonth());

        return Inertia::render('finanzas/index', [
            'month' => [
                'value' => MonthSummary::key($year, $month),
                'label' => $summary->label(),
                'closed' => $closure !== null,
                'can_close' => $closure === null && ! $isFuture,
            ],
            'months' => $this->monthOptions($year, $month),
            'summary' => $summary->toArray(),
            'closure' => $closure?->toListArray(),
            'pendingClosures' => $pending,
            'movements' => $movements,
            'lastReceipt' => $lastReceipt?->toListArray(),
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        Gate::authorize(Permission::FinanceView->value);

        [$year, $month] = MonthSummary::parseMonth($request->query('mes'));
        $key = MonthSummary::key($year, $month);

        $movements = FinancialMovement::with(['resident', 'receipt'])
            ->inMonth($year, $month)
            ->orderBy('date')->orderBy('id')
            ->get();

        Audit::log('exported', null, 'exportó los movimientos de '.MonthlyClosure::monthLabel($year, $month).' a CSV', [
            'mes' => $key,
            'movimientos' => $movements->count(),
        ]);

        return response()->streamDownload(function () use ($movements) {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }
            fwrite($out, "\xEF\xBB\xBF"); // BOM para que Excel lea los acentos
            fputcsv($out, ['Fecha', 'Tipo', 'Categoría', 'Concepto', 'Donante / proveedor', 'Residente', 'Comprobante', 'Recibo', 'Monto', 'Estado', 'Motivo de cancelación']);

            foreach ($movements as $m) {
                fputcsv($out, [
                    $m->date->format('d/m/Y'),
                    FinancialMovement::TYPES[$m->type] ?? $m->type,
                    FinancialMovement::categoryLabel($m->category),
                    $m->concept,
                    $m->party,
                    $m->resident?->folio,
                    FinancialMovement::VOUCHERS[$m->voucher_type] ?? $m->voucher_type,
                    $m->receipt?->formattedFolio(),
                    ($m->isIncome() ? '' : '-').number_format((float) $m->amount, 2, '.', ''),
                    $m->isCancelled() ? 'Cancelado' : 'Vigente',
                    $m->cancel_reason,
                ]);
            }

            fclose($out);
        }, "movimientos-{$key}.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** @return list<array{value: string, label: string}> */
    private function monthOptions(int $year, int $month): array
    {
        $options = [];
        $cursor = now()->startOfMonth();

        for ($i = 0; $i < 18; $i++) {
            $options[MonthSummary::key($cursor->year, $cursor->month)] = MonthlyClosure::monthLabel($cursor->year, $cursor->month);
            $cursor = $cursor->subMonth();
        }

        $selected = MonthSummary::key($year, $month);
        $options[$selected] ??= MonthlyClosure::monthLabel($year, $month);
        krsort($options);

        return array_values(collect($options)->map(fn ($label, $value) => ['value' => (string) $value, 'label' => $label])->all());
    }
}
