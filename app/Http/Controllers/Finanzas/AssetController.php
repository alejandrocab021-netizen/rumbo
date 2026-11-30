<?php

namespace App\Http\Controllers\Finanzas;

use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Models\Asset;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Inventario simple del patrimonio del centro. */
class AssetController extends Controller
{
    public function index(): Response
    {
        Gate::authorize(Permission::FinanceView->value);

        $assets = Asset::orderBy('category')->orderBy('name')->get();
        $toOptions = fn (array $map) => collect($map)->map(fn ($label, $value) => ['value' => $value, 'label' => $label])->values();

        return Inertia::render('finanzas/patrimonio', [
            'assets' => $assets->map->toListArray(),
            'total' => (float) $assets->where('condition', '!=', 'baja')->sum(fn (Asset $a) => (float) $a->value),
            'options' => [
                'categories' => $toOptions(Asset::CATEGORIES),
                'conditions' => $toOptions(Asset::CONDITIONS),
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize(Permission::FinanceManage->value);

        $asset = Asset::create($this->validated($request));
        Audit::log('created', $asset, 'registró el bien "'.$asset->name.'" en el patrimonio');
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Bien registrado.']);

        return back();
    }

    public function update(Request $request, int $asset): RedirectResponse
    {
        Gate::authorize(Permission::FinanceManage->value);

        $a = Asset::findOrFail($asset);
        $a->fill($this->validated($request));
        $changes = array_keys($a->getDirty());
        $a->save();

        Audit::log('updated', $a, 'actualizó el bien "'.$a->name.'" del patrimonio', ['campos' => $changes]);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Bien actualizado.']);

        return back();
    }

    /** @return array<string, mixed> */
    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category' => ['required', Rule::in(array_keys(Asset::CATEGORIES))],
            'value' => ['required', 'numeric', 'min:0', 'max:9999999999.99'],
            'acquired_on' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'location' => ['nullable', 'string', 'max:255'],
            'condition' => ['required', Rule::in(array_keys(Asset::CONDITIONS))],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], [], [
            'name' => 'nombre',
            'category' => 'categoría',
            'value' => 'valor',
            'acquired_on' => 'fecha de adquisición',
            'location' => 'ubicación',
            'condition' => 'estado',
            'notes' => 'notas',
        ]);
    }
}
