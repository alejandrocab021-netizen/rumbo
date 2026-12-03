<?php

namespace App\Http\Controllers\Inventario;

use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Models\InventoryItem;
use App\Models\InventoryMovement;
use App\Support\Audit;
use App\Support\Inventario\Stock;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

/** Entradas y salidas de consumibles. */
class MovementController extends Controller
{
    public function receive(Request $request, int $item): RedirectResponse
    {
        Gate::authorize(Permission::InventoryMove->value);

        $i = InventoryItem::with('category')->where('active', true)->findOrFail($item);
        $tracksExpiry = (bool) $i->category?->tracks_expiry;

        $data = $request->validate([
            'quantity' => ['required', 'numeric', 'gt:0', 'max:9999999'],
            'reason' => ['required', Rule::in(array_keys(InventoryMovement::ENTRY_REASONS))],
            'date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'lot_code' => ['nullable', 'string', 'max:60'],
            'expires_on' => [$tracksExpiry ? 'required' : 'nullable', 'date_format:Y-m-d'],
            'notes' => ['nullable', 'string', 'max:255'],
        ], [], $this->attributes() + ['lot_code' => 'lote', 'expires_on' => 'fecha de caducidad']);

        Stock::receive(
            $i, (float) $data['quantity'], $data['reason'], Carbon::parse($data['date']),
            $data['lot_code'] ?? null, $tracksExpiry ? $data['expires_on'] : ($data['expires_on'] ?? null), $data['notes'] ?? null,
        );

        Audit::log('created', $i, 'registró entrada de '.Stock::fmt((float) $data['quantity']).' '.$i->unit.' de "'.$i->name.'"', [
            'motivo' => $data['reason'],
        ]);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Entrada registrada.']);

        return back();
    }

    public function dispense(Request $request, int $item): RedirectResponse
    {
        Gate::authorize(Permission::InventoryMove->value);

        $i = InventoryItem::where('active', true)->findOrFail($item);

        $data = $request->validate([
            'quantity' => ['required', 'numeric', 'gt:0', 'max:9999999'],
            'reason' => ['required', Rule::in(array_keys(InventoryMovement::EXIT_REASONS))],
            'date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'lot_id' => ['nullable', 'integer', Rule::exists('inventory_lots', 'id')
                ->where('organization_id', current_organization()->id)
                ->where('item_id', $i->id)],
            'notes' => ['nullable', 'string', 'max:255'],
        ], [], $this->attributes() + ['lot_id' => 'lote']);

        Stock::dispense($i, (float) $data['quantity'], $data['reason'], Carbon::parse($data['date']), $data['lot_id'] ?? null, $data['notes'] ?? null);

        Audit::log('updated', $i, 'registró salida de '.Stock::fmt((float) $data['quantity']).' '.$i->unit.' de "'.$i->name.'"', [
            'motivo' => $data['reason'],
        ]);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Salida registrada.']);

        return back();
    }

    /** @return array<string, string> */
    private function attributes(): array
    {
        return ['quantity' => 'cantidad', 'reason' => 'motivo', 'date' => 'fecha', 'notes' => 'observaciones'];
    }
}
