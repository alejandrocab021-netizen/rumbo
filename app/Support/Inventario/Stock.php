<?php

namespace App\Support\Inventario;

use App\Models\InventoryItem;
use App\Models\InventoryLot;
use App\Models\InventoryMovement;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Entradas y salidas de consumibles. Cada operación bloquea el artículo (FOR UPDATE)
 * para que dos salidas simultáneas no dejen existencias negativas.
 */
class Stock
{
    /** Registra una entrada como un lote nuevo. */
    public static function receive(
        InventoryItem $item,
        float $quantity,
        string $reason,
        CarbonInterface $date,
        ?string $lotCode = null,
        ?string $expiresOn = null,
        ?string $notes = null,
    ): InventoryMovement {
        return DB::transaction(function () use ($item, $quantity, $reason, $date, $lotCode, $expiresOn, $notes) {
            $locked = InventoryItem::whereKey($item->id)->lockForUpdate()->firstOrFail();

            $lot = InventoryLot::create([
                'item_id' => $locked->id,
                'lot_code' => $lotCode,
                'expires_on' => $expiresOn,
                'received_on' => $date->toDateString(),
                'quantity' => $quantity,
            ]);

            $movement = InventoryMovement::create([
                'item_id' => $locked->id,
                'lot_id' => $lot->id,
                'type' => 'entrada',
                'reason' => $reason,
                'quantity' => $quantity,
                'date' => $date->toDateString(),
                'user_id' => auth()->id(),
                'notes' => $notes,
            ]);

            self::refresh($locked);
            $item->setRawAttributes($locked->getAttributes(), true);

            return $movement;
        });
    }

    /**
     * Registra una salida. Sin lote indicado, toma primero de los lotes que caducan antes
     * (y luego de los más antiguos). Devuelve un movimiento por cada lote tocado.
     *
     * @return list<InventoryMovement>
     */
    public static function dispense(
        InventoryItem $item,
        float $quantity,
        string $reason,
        CarbonInterface $date,
        ?int $lotId = null,
        ?string $notes = null,
    ): array {
        return DB::transaction(function () use ($item, $quantity, $reason, $date, $lotId, $notes) {
            $locked = InventoryItem::whereKey($item->id)->lockForUpdate()->firstOrFail();

            $lots = InventoryLot::where('item_id', $locked->id)
                ->where('quantity', '>', 0)
                ->when($lotId, fn ($q) => $q->whereKey($lotId))
                ->orderByRaw('expires_on asc nulls last')
                ->orderBy('received_on')
                ->orderBy('id')
                ->get();

            $available = (float) $lots->sum(fn (InventoryLot $l) => (float) $l->quantity);
            if ($quantity - $available > 0.001) {
                throw ValidationException::withMessages([
                    'quantity' => 'Solo hay '.self::fmt($available).' '.$locked->unit.' disponibles'.($lotId ? ' en ese lote.' : '.'),
                ]);
            }

            $pending = $quantity;
            $movements = [];
            foreach ($lots as $lot) {
                if ($pending <= 0.001) {
                    break;
                }
                $take = min($pending, (float) $lot->quantity);
                $lot->update(['quantity' => round((float) $lot->quantity - $take, 2)]);
                $movements[] = InventoryMovement::create([
                    'item_id' => $locked->id,
                    'lot_id' => $lot->id,
                    'type' => 'salida',
                    'reason' => $reason,
                    'quantity' => $take,
                    'date' => $date->toDateString(),
                    'user_id' => auth()->id(),
                    'notes' => $notes,
                ]);
                $pending -= $take;
            }

            self::refresh($locked);
            $item->setRawAttributes($locked->getAttributes(), true);

            return $movements;
        });
    }

    /** Recalcula la existencia del artículo como la suma de sus lotes. */
    public static function refresh(InventoryItem $item): void
    {
        $sum = (float) InventoryLot::where('item_id', $item->id)->sum('quantity');
        $item->forceFill(['stock' => round($sum, 2)])->save();
    }

    public static function fmt(float $n): string
    {
        return rtrim(rtrim(number_format($n, 2, '.', ','), '0'), '.');
    }
}
