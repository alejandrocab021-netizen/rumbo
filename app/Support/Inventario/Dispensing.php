<?php

namespace App\Support\Inventario;

use App\Enums\Permission;
use App\Models\InventoryItem;
use App\Models\InventoryLot;
use App\Models\InventoryMovement;
use App\Models\Prescription;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Surtido de recetas desde el inventario: una salida por consumo ligada a la receta.
 * Solo aplica si el centro tiene el módulo Inventario y el usuario puede registrar salidas.
 */
class Dispensing
{
    public static function allowedFor(User $user): bool
    {
        return (bool) current_organization()?->hasModule('inventario')
            && $user->can(Permission::InventoryMove->value);
    }

    /**
     * Artículos consumibles activos para elegir al surtir (los de "Medicamentos" primero),
     * con sus lotes disponibles en orden FEFO.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function itemOptions(): array
    {
        return InventoryItem::query()
            ->where('active', true)
            ->whereHas('category', fn ($q) => $q->where('kind', 'consumible')->where('active', true))
            ->with([
                'category:id,name',
                'lots' => fn ($q) => $q->where('quantity', '>', 0)
                    ->orderByRaw('expires_on asc nulls last')->orderBy('received_on')->orderBy('id'),
            ])
            ->get()
            ->sortBy(fn (InventoryItem $i) => [str_starts_with(mb_strtolower($i->category->name), 'medicamento') ? 0 : 1, $i->name])
            ->map(fn (InventoryItem $i) => [
                'id' => $i->id,
                'name' => $i->name,
                'category' => $i->category->name,
                'unit' => $i->unit,
                'stock' => (float) $i->stock,
                'lots' => $i->lots->map(fn (InventoryLot $l) => [
                    'id' => $l->id,
                    'code' => $l->lot_code,
                    'expires_on' => $l->expires_on?->toDateString(),
                    'quantity' => (float) $l->quantity,
                ])->values()->all(),
            ])
            ->values()
            ->all();
    }

    /**
     * Descuenta del inventario lo surtido y liga los movimientos a la receta. Recuerda el artículo
     * en la receta para la próxima vez.
     *
     * @return list<InventoryMovement>
     */
    public static function dispense(Prescription $prescription, InventoryItem $item, float $quantity, ?int $lotId, ?string $notes, string $folio): array
    {
        return DB::transaction(function () use ($prescription, $item, $quantity, $lotId, $notes, $folio) {
            $movements = Stock::dispense($item, $quantity, 'consumo', now(), $lotId,
                mb_substr(trim("Surtido de receta · {$folio}".($notes ? " · {$notes}" : '')), 0, 255));

            InventoryMovement::whereIn('id', array_map(fn (InventoryMovement $m) => $m->id, $movements))
                ->update(['prescription_id' => $prescription->id]);

            if ($prescription->inventory_item_id !== $item->id) {
                $prescription->update(['inventory_item_id' => $item->id]);
            }

            return $movements;
        });
    }

    /**
     * Total surtido por receta (en la unidad del artículo), para mostrarlo junto a cada receta.
     *
     * @param  array<int, int>  $prescriptionIds
     * @return array<int, array{quantity: float, last: string|null}>
     */
    public static function totals(array $prescriptionIds): array
    {
        if ($prescriptionIds === []) {
            return [];
        }

        return InventoryMovement::query()
            ->whereIn('prescription_id', $prescriptionIds)
            ->where('type', 'salida')
            ->selectRaw('prescription_id, sum(quantity) as total, max(date) as last')
            ->groupBy('prescription_id')
            ->get()
            ->mapWithKeys(fn (InventoryMovement $m) => [(int) $m->prescription_id => [
                'quantity' => (float) $m->getAttribute('total'),
                'last' => $m->getAttribute('last') ? substr((string) $m->getAttribute('last'), 0, 10) : null,
            ]])
            ->all();
    }
}
