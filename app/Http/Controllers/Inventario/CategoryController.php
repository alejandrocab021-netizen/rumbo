<?php

namespace App\Http\Controllers\Inventario;

use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Models\InventoryCategory;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Categorías del inventario, editables por cada centro. */
class CategoryController extends Controller
{
    public function index(): Response
    {
        Gate::authorize(Permission::InventoryView->value);
        InventoryCategory::ensureDefaults();

        $categories = InventoryCategory::withCount(['items', 'assets'])->orderBy('kind')->orderBy('name')->get();

        return Inertia::render('inventario/categorias', [
            'categories' => $categories->map(fn (InventoryCategory $c) => $c->toListArray() + [
                'count' => $c->kind === 'activo' ? $c->assets_count : $c->items_count,
            ]),
            'kinds' => collect(InventoryCategory::KINDS)->map(fn ($label, $value) => ['value' => $value, 'label' => $label])->values(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize(Permission::InventoryManage->value);
        InventoryCategory::ensureDefaults();

        $data = $this->validated($request);
        $category = InventoryCategory::create($data + ['active' => true]);
        Audit::log('created', $category, 'creó la categoría de inventario "'.$category->name.'"');
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Categoría creada.']);

        return back();
    }

    public function update(Request $request, int $category): RedirectResponse
    {
        Gate::authorize(Permission::InventoryManage->value);

        $c = InventoryCategory::withCount(['items', 'assets'])->findOrFail($category);
        $data = $this->validated($request, $c);

        // El tipo no cambia si ya tiene artículos o activos registrados.
        if ($data['kind'] !== $c->kind && ($c->items_count + $c->assets_count) > 0) {
            return back()->withErrors(['kind' => 'No se puede cambiar el tipo de una categoría que ya tiene registros.']);
        }

        $c->fill($data + ['active' => $request->boolean('active', true)]);
        $changes = array_keys($c->getDirty());
        $c->save();

        Audit::log('updated', $c, 'actualizó la categoría de inventario "'.$c->name.'"', ['campos' => $changes]);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Categoría actualizada.']);

        return back();
    }

    /** @return array{name: string, kind: string, tracks_expiry: bool} */
    private function validated(Request $request, ?InventoryCategory $category = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80', Rule::unique('inventory_categories', 'name')
                ->where('organization_id', current_organization()->id)
                ->ignore($category?->id)],
            'kind' => ['required', Rule::in(array_keys(InventoryCategory::KINDS))],
            'tracks_expiry' => ['boolean'],
            'active' => ['boolean'],
        ], [], ['name' => 'nombre', 'kind' => 'tipo', 'tracks_expiry' => 'caducidad']);

        return [
            'name' => $data['name'],
            'kind' => $data['kind'],
            'tracks_expiry' => $data['kind'] === 'consumible' && (bool) ($data['tracks_expiry'] ?? false),
        ];
    }
}
