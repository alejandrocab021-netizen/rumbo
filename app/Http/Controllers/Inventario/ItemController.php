<?php

namespace App\Http\Controllers\Inventario;

use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Models\InventoryCategory;
use App\Models\InventoryItem;
use App\Models\InventoryLot;
use App\Models\InventoryMovement;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Existencias: artículos consumibles (medicamentos, alimentos, limpieza...). */
class ItemController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize(Permission::InventoryView->value);
        InventoryCategory::ensureDefaults();

        $categoryId = $request->integer('categoria') ?: null;
        $search = trim((string) $request->query('buscar', ''));
        $filter = (string) $request->query('ver', '');

        $items = InventoryItem::query()
            ->with(['category', 'lots' => fn ($q) => $q->where('quantity', '>', 0)])
            ->when($categoryId, fn ($q) => $q->where('category_id', $categoryId))
            ->when($search !== '', fn ($q) => $q->where('name', 'ilike', '%'.addcslashes($search, '%_\\').'%'))
            ->when($filter === 'bajo_minimo', fn ($q) => $q->belowMinimum())
            ->when($filter === 'por_caducar', fn ($q) => $q->whereHas('lots', fn ($l) => $l->expiringSoon()))
            ->when($filter !== 'inactivos', fn ($q) => $q->where('active', true), fn ($q) => $q->where('active', false))
            ->orderBy('name')
            ->get();

        return Inertia::render('inventario/index', [
            'items' => $items->map->toListArray(),
            'filters' => ['categoria' => $categoryId, 'buscar' => $search, 'ver' => $filter],
            'stats' => [
                'items' => InventoryItem::where('active', true)->count(),
                'below_minimum' => InventoryItem::belowMinimum()->count(),
                'expiring' => InventoryLot::expiringSoon()->whereDate('expires_on', '>=', now()->toDateString())->count(),
                'expired' => InventoryLot::expiringSoon()->whereDate('expires_on', '<', now()->toDateString())->count(),
            ],
            'options' => $this->options(),
        ]);
    }

    public function show(int $item): Response
    {
        Gate::authorize(Permission::InventoryView->value);

        $i = InventoryItem::with(['category', 'lots'])->findOrFail($item);
        $lots = $i->lots()->where('quantity', '>', 0)->orderByRaw('expires_on asc nulls last')->orderBy('received_on')->get();
        $movements = InventoryMovement::where('item_id', $i->id)
            ->with(['lot', 'user:id,name'])
            ->orderByDesc('date')->orderByDesc('id')
            ->limit(200)
            ->get();

        return Inertia::render('inventario/articulo', [
            'item' => $i->toListArray(),
            'lots' => $lots->map->toListArray(),
            'movements' => $movements->map->toListArray(),
            'options' => $this->options(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize(Permission::InventoryManage->value);

        $item = InventoryItem::create($this->validated($request));
        Audit::log('created', $item, 'registró el artículo "'.$item->name.'" en el inventario');
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Artículo registrado.']);

        return redirect()->route('inventario.items.show', $item->id);
    }

    public function update(Request $request, int $item): RedirectResponse
    {
        Gate::authorize(Permission::InventoryManage->value);

        $i = InventoryItem::findOrFail($item);
        $i->fill($this->validated($request) + ['active' => $request->boolean('active', true)]);
        $changes = array_keys($i->getDirty());
        $i->save();

        Audit::log('updated', $i, 'actualizó el artículo "'.$i->name.'" del inventario', ['campos' => $changes]);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Artículo actualizado.']);

        return back();
    }

    /** @return array<string, mixed> */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category_id' => ['required', 'integer', Rule::exists('inventory_categories', 'id')
                ->where('organization_id', current_organization()->id)
                ->where('kind', 'consumible')],
            'unit' => ['required', Rule::in(array_keys(InventoryItem::UNITS))],
            'min_stock' => ['nullable', 'numeric', 'min:0', 'max:9999999999'],
            'location' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], [], [
            'name' => 'nombre',
            'category_id' => 'categoría',
            'unit' => 'unidad',
            'min_stock' => 'existencia mínima',
            'location' => 'ubicación',
            'notes' => 'notas',
        ]);
        $data['min_stock'] = $data['min_stock'] ?? 0;

        return $data;
    }

    /** @return array<string, mixed> */
    private function options(): array
    {
        $toOptions = fn (array $map) => collect($map)->map(fn ($label, $value) => ['value' => $value, 'label' => $label])->values();

        return [
            'categories' => InventoryCategory::where('kind', 'consumible')->where('active', true)->orderBy('name')->get()
                ->map(fn (InventoryCategory $c) => ['value' => $c->id, 'label' => $c->name, 'tracks_expiry' => $c->tracks_expiry]),
            'units' => $toOptions(InventoryItem::UNITS),
            'entry_reasons' => $toOptions(InventoryMovement::ENTRY_REASONS),
            'exit_reasons' => $toOptions(InventoryMovement::EXIT_REASONS),
        ];
    }
}
