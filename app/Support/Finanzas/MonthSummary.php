<?php

namespace App\Support\Finanzas;

use App\Models\Budget;
use App\Models\FinancialMovement;
use App\Models\MonthlyClosure;
use Illuminate\Support\Carbon;

/**
 * Totales de un mes del centro activo (solo movimientos no cancelados).
 */
class MonthSummary
{
    /** @var array<string, float> */
    public array $byCategory = [];

    public float $income = 0;

    public float $expense = 0;

    public float $budget = 0;

    public int $count = 0;

    public function __construct(public int $year, public int $month)
    {
        $rows = FinancialMovement::active()->inMonth($year, $month)
            ->selectRaw('type, category, sum(amount) as total, count(*) as n')
            ->groupBy('type', 'category')
            ->get();

        foreach ($rows as $row) {
            $total = (float) $row->getAttribute('total');
            $this->byCategory[(string) $row->getAttribute('category')] = $total;
            $this->count += (int) $row->getAttribute('n');

            if ($row->getAttribute('type') === 'ingreso') {
                $this->income += $total;
            } else {
                $this->expense += $total;
            }
        }

        $this->budget = Budget::totalFor($year, $month);
    }

    /**
     * Lee "2026-11" (o null) y devuelve [año, mes]; por omisión, el mes actual.
     *
     * @return array{0: int, 1: int}
     */
    public static function parseMonth(?string $value): array
    {
        if ($value && preg_match('/^(\d{4})-(\d{2})$/', $value, $m) && (int) $m[2] >= 1 && (int) $m[2] <= 12 && (int) $m[1] >= 2000 && (int) $m[1] <= 2100) {
            return [(int) $m[1], (int) $m[2]];
        }

        return [(int) now()->year, (int) now()->month];
    }

    public static function key(int $year, int $month): string
    {
        return sprintf('%04d-%02d', $year, $month);
    }

    public function balance(): float
    {
        return $this->income - $this->expense;
    }

    public function budgetUsedPercent(): ?int
    {
        return $this->budget > 0 ? (int) round($this->expense / $this->budget * 100) : null;
    }

    public function label(): string
    {
        return MonthlyClosure::monthLabel($this->year, $this->month);
    }

    /** @return list<array{category: string, label: string, amount: float}> */
    public function incomeByCategory(): array
    {
        return $this->categoryRows(FinancialMovement::INCOME_CATEGORIES);
    }

    /** @return list<array{category: string, label: string, amount: float}> */
    public function expenseByCategory(): array
    {
        return $this->categoryRows(FinancialMovement::EXPENSE_CATEGORIES);
    }

    /**
     * @param  array<string, string>  $categories
     * @return list<array{category: string, label: string, amount: float}>
     */
    private function categoryRows(array $categories): array
    {
        $rows = [];
        foreach ($categories as $key => $label) {
            $rows[] = ['category' => $key, 'label' => $label, 'amount' => $this->byCategory[$key] ?? 0.0];
        }

        return $rows;
    }

    public function start(): Carbon
    {
        return Carbon::create($this->year, $this->month, 1)->startOfDay();
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'income' => $this->income,
            'expense' => $this->expense,
            'balance' => $this->balance(),
            'budget' => $this->budget,
            'budget_used_percent' => $this->budgetUsedPercent(),
            'count' => $this->count,
            'income_by_category' => $this->incomeByCategory(),
            'expense_by_category' => $this->expenseByCategory(),
        ];
    }
}
