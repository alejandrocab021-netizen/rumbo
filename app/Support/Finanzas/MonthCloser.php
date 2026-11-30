<?php

namespace App\Support\Finanzas;

use App\Models\FinancialMovement;
use App\Models\MonthlyClosure;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Cierra un mes del centro activo: genera el PDF del cierre (totales por categoría y movimientos),
 * lo guarda en el disco privado y registra su hash SHA-256.
 */
class MonthCloser
{
    public static function close(int $year, int $month, User $by): MonthlyClosure
    {
        $org = current_organization();
        $label = MonthlyClosure::monthLabel($year, $month);

        return DB::transaction(function () use ($year, $month, $by, $org, $label) {
            // Bloquea el centro para evitar dos cierres simultáneos del mismo mes.
            DB::table('organizations')->where('id', $org->id)->lockForUpdate()->first();

            if (MonthlyClosure::isClosed($year, $month)) {
                throw ValidationException::withMessages(['month' => "{$label} ya está cerrado."]);
            }

            $summary = new MonthSummary($year, $month);
            $movements = FinancialMovement::with(['resident', 'receipt'])
                ->inMonth($year, $month)
                ->orderBy('date')->orderBy('id')
                ->get();

            $closedAt = now();
            $pdf = Pdf::loadView('pdf.cierre', [
                'org' => PdfBranding::for($org),
                'label' => $label,
                'summary' => $summary,
                'movements' => $movements,
                'closedBy' => $by->name,
                'closedAt' => $closedAt,
                'requiresSignature' => $org->hasModule('comite'),
            ])->setPaper('letter')->output();

            $hash = hash('sha256', $pdf);
            $path = sprintf('finanzas/%d/cierres/%s-%s.pdf', $org->id, MonthSummary::key($year, $month), Str::lower(Str::random(8)));
            Storage::disk('local')->put($path, $pdf);

            $byCategory = [];
            foreach ([...$summary->incomeByCategory(), ...$summary->expenseByCategory()] as $row) {
                $byCategory[$row['category']] = $row['amount'];
            }

            return MonthlyClosure::create([
                'year' => $year,
                'month' => $month,
                'total_income' => $summary->income,
                'total_expense' => $summary->expense,
                'totals_by_category' => $byCategory,
                'movements_count' => $summary->count,
                'pdf_path' => $path,
                'pdf_hash' => $hash,
                'closed_by' => $by->id,
                'closed_at' => $closedAt,
            ]);
        });
    }
}
