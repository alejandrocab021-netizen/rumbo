<?php

namespace App\Http\Controllers\Finanzas;

use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Models\FinancialMovement;
use App\Models\MonthlyClosure;
use App\Models\Receipt;
use App\Models\Resident;
use App\Support\Audit;
use App\Support\Finanzas\MontoEnLetras;
use App\Support\Folio;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Registro, edición y cancelación de movimientos (ingresos y egresos). */
class MovementController extends Controller
{
    public function create(Request $request): Response
    {
        Gate::authorize(Permission::FinanceManage->value);

        $type = $request->query('tipo') === 'egreso' ? 'egreso' : 'ingreso';

        return Inertia::render('finanzas/movimiento', [
            'movement' => null,
            'defaults' => [
                'type' => $type,
                'date' => now()->toDateString(),
                'issue_receipt' => $type === 'ingreso',
            ],
            ...$this->formOptions(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize(Permission::FinanceManage->value);

        $data = $this->validated($request);
        $issueReceipt = $data['type'] === 'ingreso' && $request->boolean('issue_receipt');

        if ($issueReceipt && blank($data['party'] ?? null)) {
            throw ValidationException::withMessages(['party' => 'Escribe el nombre del donante para emitir el recibo.']);
        }

        $movement = DB::transaction(function () use ($request, $data, $issueReceipt) {
            $receipt = null;

            if ($issueReceipt) {
                $org = current_organization();
                $receipt = Receipt::create([
                    'folio' => Folio::next('receipt', (int) $org->receipt_start_folio),
                    'date' => $data['date'],
                    'received_from' => $data['party'],
                    'amount' => $data['amount'],
                    'amount_words' => MontoEnLetras::pesos($data['amount']),
                    'concept' => $data['concept'],
                    'legend' => $org->receipt_legend,
                    'issued_by' => $request->user()->id,
                ]);
                $data['voucher_type'] = 'recibo';
            }

            $movement = FinancialMovement::create([
                ...collect($data)->except('attachment')->all(),
                'receipt_id' => $receipt?->id,
                'created_by' => $request->user()->id,
            ]);

            $this->storeAttachment($request, $movement);

            Audit::log('created', $movement, "registró un {$movement->type} de $".number_format((float) $movement->amount, 2), [
                'categoria' => $movement->category,
            ]);

            if ($receipt) {
                Audit::log('issued', $receipt, 'emitió el recibo simple '.$receipt->formattedFolio());
            }

            return $movement;
        });

        $message = $movement->receipt_id
            ? 'Movimiento registrado. Se generó el recibo simple No. '.$movement->receipt->formattedFolio().'.'
            : 'Movimiento registrado.';

        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return redirect('/finanzas?mes='.$movement->date->format('Y-m'));
    }

    public function edit(int $movement): Response
    {
        Gate::authorize(Permission::FinanceManage->value);

        $m = FinancialMovement::with(['resident', 'receipt'])->findOrFail($movement);
        abort_if($m->isCancelled(), 403, 'El movimiento está cancelado.');
        abort_if(MonthlyClosure::isDateClosed($m->date), 403, 'El mes de este movimiento está cerrado.');

        return Inertia::render('finanzas/movimiento', [
            'movement' => [
                ...$m->toListArray(),
                'resident_id' => $m->resident_id,
                'attachment_name' => $m->attachment_name,
                'locked' => $m->receipt !== null && ! $m->receipt->isCancelled(),
            ],
            'defaults' => null,
            ...$this->formOptions($m->resident_id),
        ]);
    }

    public function update(Request $request, int $movement): RedirectResponse
    {
        Gate::authorize(Permission::FinanceManage->value);

        $m = FinancialMovement::with('receipt')->findOrFail($movement);
        abort_if($m->isCancelled(), 403, 'El movimiento está cancelado.');

        if (MonthlyClosure::isDateClosed($m->date)) {
            throw ValidationException::withMessages(['date' => 'El mes de este movimiento está cerrado; ya no se puede editar.']);
        }

        $data = $this->validated($request);

        if ($m->receipt && ! $m->receipt->isCancelled()) {
            $locked = $data['type'] !== $m->type
                || round((float) $data['amount'], 2) !== round((float) $m->amount, 2)
                || $data['date'] !== $m->date->toDateString()
                || ($data['party'] ?? null) !== $m->party
                || $data['concept'] !== $m->concept;

            if ($locked) {
                throw ValidationException::withMessages([
                    'amount' => 'Este movimiento tiene el recibo '.$m->receipt->formattedFolio().'. Para cambiar tipo, monto, fecha, concepto o donante, cancela el movimiento y regístralo de nuevo.',
                ]);
            }

            $data['voucher_type'] = 'recibo';
        }

        $m->fill(collect($data)->except('attachment')->all());
        $changes = array_keys($m->getDirty());
        $m->save();
        $this->storeAttachment($request, $m);

        Audit::log('updated', $m, 'editó un movimiento financiero', ['campos' => $changes]);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Movimiento actualizado.']);

        return redirect('/finanzas?mes='.$m->date->format('Y-m'));
    }

    public function cancel(Request $request, int $movement): RedirectResponse
    {
        Gate::authorize(Permission::FinanceManage->value);

        $m = FinancialMovement::with('receipt')->findOrFail($movement);

        $data = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:255'],
        ], [], ['reason' => 'motivo']);

        if ($m->isCancelled()) {
            throw ValidationException::withMessages(['reason' => 'El movimiento ya estaba cancelado.']);
        }

        if (MonthlyClosure::isDateClosed($m->date)) {
            throw ValidationException::withMessages(['reason' => 'El mes de este movimiento está cerrado; ya no se puede cancelar.']);
        }

        DB::transaction(function () use ($request, $m, $data) {
            $m->forceFill([
                'cancelled_at' => now(),
                'cancelled_by' => $request->user()->id,
                'cancel_reason' => $data['reason'],
            ])->save();

            Audit::log('cancelled', $m, 'canceló un movimiento financiero', ['motivo' => $data['reason']]);

            if ($m->receipt && ! $m->receipt->isCancelled()) {
                $m->receipt->forceFill([
                    'cancelled_at' => now(),
                    'cancelled_by' => $request->user()->id,
                    'cancel_reason' => $data['reason'],
                ])->save();
                Audit::log('cancelled', $m->receipt, 'canceló el recibo '.$m->receipt->formattedFolio().' al cancelar su movimiento', ['motivo' => $data['reason']]);
            }
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Movimiento cancelado.']);

        return back();
    }

    public function attachment(int $movement): StreamedResponse
    {
        Gate::authorize(Permission::FinanceView->value);

        $m = FinancialMovement::findOrFail($movement);
        abort_unless($m->attachment_path && Storage::disk('local')->exists($m->attachment_path), 404);

        Audit::log('viewed', $m, 'descargó el comprobante de un movimiento');

        return Storage::disk('local')->download($m->attachment_path, $m->attachment_name ?: basename($m->attachment_path));
    }

    /** @return array<string, mixed> */
    private function validated(Request $request): array
    {
        $type = $request->input('type') === 'egreso' ? 'egreso' : 'ingreso';
        $orgId = current_organization()->id;

        $data = $request->validate([
            'type' => ['required', Rule::in(array_keys(FinancialMovement::TYPES))],
            'amount' => ['required', 'numeric', 'gt:0', 'max:9999999999.99', 'decimal:0,2'],
            'date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'category' => ['required', Rule::in(array_keys(FinancialMovement::categoriesFor($type)))],
            'concept' => ['required', 'string', 'max:255'],
            'party' => ['nullable', 'string', 'max:255'],
            'resident_id' => ['nullable', 'integer', Rule::exists('residents', 'id')->where('organization_id', $orgId)],
            'voucher_type' => ['required', Rule::in(array_keys(FinancialMovement::VOUCHERS))],
            'attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,heic,pdf', 'max:10240'],
            'issue_receipt' => ['boolean'],
        ], [
            'amount.gt' => 'Escribe un monto mayor a cero.',
            'concept.required' => 'Escribe el concepto.',
            'date.before_or_equal' => 'La fecha no puede ser futura.',
        ], [
            'type' => 'tipo de movimiento',
            'amount' => 'monto',
            'date' => 'fecha',
            'category' => 'categoría',
            'concept' => 'concepto',
            'party' => $type === 'ingreso' ? 'donante' : 'proveedor o beneficiario',
            'resident_id' => 'residente',
            'voucher_type' => 'comprobante',
            'attachment' => 'archivo del comprobante',
        ]);

        $date = Carbon::parse($data['date']);
        if (MonthlyClosure::isClosed($date->year, $date->month)) {
            throw ValidationException::withMessages([
                'date' => 'El mes de '.MonthlyClosure::monthLabel($date->year, $date->month).' está cerrado; no se pueden registrar ni mover movimientos a esa fecha.',
            ]);
        }

        if ($type === 'egreso') {
            $data['resident_id'] = null;
        }

        unset($data['issue_receipt']);
        $data['amount'] = number_format((float) $data['amount'], 2, '.', '');

        return $data;
    }

    private function storeAttachment(Request $request, FinancialMovement $movement): void
    {
        if (! $request->hasFile('attachment')) {
            return;
        }

        $file = $request->file('attachment');
        $movement->forceFill([
            'attachment_path' => $file->store('finanzas/'.$movement->organization_id.'/comprobantes', 'local'),
            'attachment_name' => mb_substr($file->getClientOriginalName(), 0, 255),
        ])->save();
    }

    /** Folio que tendría el siguiente recibo (solo informativo; el definitivo lo asigna Folio::next). */
    public static function nextReceiptFolio(): int
    {
        $org = current_organization();
        $last = DB::table('folio_counters')->where('organization_id', $org->id)->where('key', 'receipt')->value('last_value');

        return $last === null ? max(1, (int) $org->receipt_start_folio) : ((int) $last) + 1;
    }

    /** @return array<string, mixed> */
    private function formOptions(?int $includeResident = null): array
    {
        $residents = Resident::query()
            ->where(fn ($q) => $q->whereIn('status', ['valoracion', 'tratamiento'])->when($includeResident, fn ($q) => $q->orWhere('id', $includeResident)))
            ->orderBy('folio')
            ->get()
            ->map(fn (Resident $r) => ['id' => $r->id, 'label' => $r->folio.' · '.$r->fullName()]);

        $toOptions = fn (array $map) => collect($map)->map(fn ($label, $value) => ['value' => $value, 'label' => $label])->values();

        return [
            'options' => [
                'income_categories' => $toOptions(FinancialMovement::INCOME_CATEGORIES),
                'expense_categories' => $toOptions(FinancialMovement::EXPENSE_CATEGORIES),
                'vouchers' => $toOptions(FinancialMovement::VOUCHERS),
                'residents' => $residents,
            ],
            'nextReceiptFolio' => Receipt::formatFolio(self::nextReceiptFolio()),
        ];
    }
}
