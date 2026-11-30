<?php

namespace App\Http\Controllers\Finanzas;

use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Models\Budget;
use App\Models\FinancialMovement;
use App\Models\MonthlyClosure;
use App\Support\Audit;
use App\Support\Finanzas\MonthSummary;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** Presupuesto mensual de egresos por categoría. */
class BudgetController extends Controller
{
    public function edit(Request $request): Response
    {
        Gate::authorize(Permission::FinanceView->value);

        [$year, $month] = MonthSummary::parseMonth($request->query('mes'));
        $summary = new MonthSummary($year, $month);

        $budgets = Budget::where('year', $year)->where('month', $month)->pluck('amount', 'category');
        $copiedFrom = null;

        if ($budgets->isEmpty()) {
            $prev = Carbon::create($year, $month, 1)->subMonth();
            $budgets = Budget::where('year', $prev->year)->where('month', $prev->month)->pluck('amount', 'category');
            $copiedFrom = $budgets->isNotEmpty() ? MonthlyClosure::monthLabel($prev->year, $prev->month) : null;
        }

        $rows = collect(FinancialMovement::EXPENSE_CATEGORIES)->map(fn ($label, $key) => [
            'category' => $key,
            'label' => $label,
            'amount' => (float) ($budgets[$key] ?? 0),
            'spent' => $summary->byCategory[$key] ?? 0.0,
        ])->values();

        return Inertia::render('finanzas/presupuesto', [
            'month' => [
                'value' => MonthSummary::key($year, $month),
                'label' => $summary->label(),
                'closed' => MonthlyClosure::isClosed($year, $month),
            ],
            'rows' => $rows,
            'copiedFrom' => $copiedFrom,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        Gate::authorize(Permission::FinanceManage->value);

        $data = $request->validate([
            'month' => ['required', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/'],
            'amounts' => ['required', 'array'],
            'amounts.*' => ['nullable', 'numeric', 'min:0', 'max:9999999999.99'],
        ], [], ['month' => 'mes', 'amounts.*' => 'monto']);

        [$year, $month] = MonthSummary::parseMonth($data['month']);

        if (MonthlyClosure::isClosed($year, $month)) {
            throw ValidationException::withMessages(['month' => 'El mes está cerrado; su presupuesto ya no se puede cambiar.']);
        }

        DB::transaction(function () use ($data, $year, $month) {
            foreach (array_keys(FinancialMovement::EXPENSE_CATEGORIES) as $category) {
                Budget::updateOrCreate(
                    ['year' => $year, 'month' => $month, 'category' => $category],
                    ['amount' => round((float) ($data['amounts'][$category] ?? 0), 2)],
                );
            }
        });

        $total = Budget::totalFor($year, $month);
        Audit::log('updated', null, 'actualizó el presupuesto de '.MonthlyClosure::monthLabel($year, $month), ['total' => $total]);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Presupuesto guardado.']);

        return redirect('/finanzas?mes='.MonthSummary::key($year, $month));
    }
}
