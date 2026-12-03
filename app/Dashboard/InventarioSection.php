<?php

namespace App\Dashboard;

use App\Enums\Permission;
use App\Models\InventoryAsset;
use App\Models\InventoryItem;
use App\Models\InventoryLot;
use App\Models\User;

/** Sección de Inventario en el panel de inicio: alertas de existencias, caducidad y préstamos vencidos. */
class InventarioSection implements DashboardSection
{
    public function key(): string
    {
        return 'inventario';
    }

    public function order(): int
    {
        return 50;
    }

    public function visibleTo(User $user): bool
    {
        return $user->can(Permission::InventoryView->value)
            && (bool) current_organization()?->hasModule('inventario');
    }

    public function data(User $user): array
    {
        $today = now()->toDateString();
        $lots = InventoryLot::expiringSoon()->get(['expires_on']);

        return [
            'below_minimum' => InventoryItem::belowMinimum()->count(),
            'expiring' => $lots->filter(fn (InventoryLot $l) => $l->expires_on->toDateString() >= $today)->count(),
            'expired' => $lots->filter(fn (InventoryLot $l) => $l->expires_on->toDateString() < $today)->count(),
            'overdue_loans' => InventoryAsset::where('status', 'prestado')->whereDate('due_on', '<', $today)->count(),
        ];
    }
}
