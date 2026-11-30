<?php

namespace App\Http\Controllers\Finanzas;

use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Models\MonthlyClosure;
use App\Models\Receipt;
use App\Support\Audit;
use App\Support\Finanzas\PdfBranding;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** Recibos simples de donativo: listado, PDF y cancelación. */
class ReceiptController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize(Permission::FinanceView->value);

        $search = trim((string) $request->query('q', ''));

        $receipts = Receipt::with('canceller')
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($q) use ($search) {
                    $q->where('received_from', 'ilike', '%'.$search.'%')
                        ->orWhere('concept', 'ilike', '%'.$search.'%');
                    if (ctype_digit($search)) {
                        $q->orWhere('folio', (int) $search);
                    }
                });
            })
            ->orderByDesc('folio')
            ->paginate(25)
            ->withQueryString()
            ->through(fn (Receipt $r) => $r->toListArray());

        return Inertia::render('finanzas/recibos', [
            'receipts' => $receipts,
            'filters' => ['q' => $search],
        ]);
    }

    public function pdf(int $receipt): HttpResponse
    {
        Gate::authorize(Permission::FinanceView->value);

        $r = Receipt::with(['issuer', 'canceller'])->findOrFail($receipt);

        Audit::log('exported', $r, 'descargó el recibo simple '.$r->formattedFolio());

        return Pdf::loadView('pdf.recibo', [
            'receipt' => $r,
            'org' => PdfBranding::for(current_organization()),
        ])->setPaper('letter')->stream('recibo-'.$r->formattedFolio().'.pdf');
    }

    public function cancel(Request $request, int $receipt): RedirectResponse
    {
        Gate::authorize(Permission::FinanceManage->value);

        $r = Receipt::findOrFail($receipt);

        $data = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:255'],
        ], [], ['reason' => 'motivo']);

        if ($r->isCancelled()) {
            throw ValidationException::withMessages(['reason' => 'El recibo ya estaba cancelado.']);
        }

        if (MonthlyClosure::isDateClosed($r->date)) {
            throw ValidationException::withMessages(['reason' => 'El mes de este recibo está cerrado; ya no se puede cancelar.']);
        }

        $r->forceFill([
            'cancelled_at' => now(),
            'cancelled_by' => $request->user()->id,
            'cancel_reason' => $data['reason'],
        ])->save();

        Audit::log('cancelled', $r, 'canceló el recibo simple '.$r->formattedFolio(), ['motivo' => $data['reason']]);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Recibo '.$r->formattedFolio().' cancelado.']);

        return back();
    }
}
