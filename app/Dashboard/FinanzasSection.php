<?php

namespace App\Dashboard;

use App\Enums\Permission;
use App\Models\MonthlyClosure;
use App\Models\User;
use App\Support\Finanzas\MonthSummary;

/** Sección de Finanzas en el panel de inicio: ingresos y egresos del mes y cierres sin firma. */
class FinanzasSection implements DashboardSection
{
    public function key(): string
    {
        return 'finanzas';
    }

    public function order(): int
    {
        return 30;
    }

    public function visibleTo(User $user): bool
    {
        return $user->can(Permission::FinanceView->value)
            && (bool) current_organization()?->hasModule('finanzas');
    }

    public function data(User $user): array
    {
        $summary = new MonthSummary((int) now()->year, (int) now()->month);

        $pending = MonthlyClosure::whereNull('signed_at')
            ->orderByDesc('year')->orderByDesc('month')
            ->get()
            ->filter->awaitingSignature()
            ->map(fn (MonthlyClosure $c) => [
                'id' => $c->id,
                'title' => 'Cierre de '.MonthlyClosure::monthName($c->month).' sin firma del Comité',
            ])
            ->values();

        return [
            'month' => MonthlyClosure::monthName($summary->month),
            'income' => $summary->income,
            'expense' => $summary->expense,
            'budget' => $summary->budget,
            'budget_used_percent' => $summary->budgetUsedPercent(),
            'income_detail' => $this->incomeDetail($summary),
            'pending_closures' => $pending,
            'can_review' => $user->can(Permission::FinanceReview->value),
        ];
    }

    private function incomeDetail(MonthSummary $summary): string
    {
        $top = collect($summary->incomeByCategory())->filter(fn ($r) => $r['amount'] > 0)->sortByDesc('amount')->take(2)->pluck('label');

        return $top->isEmpty() ? 'Sin ingresos registrados' : $top->implode(' y ');
    }
}
