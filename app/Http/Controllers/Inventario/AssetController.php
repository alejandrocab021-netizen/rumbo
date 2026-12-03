<?php

namespace App\Http\Controllers\Inventario;

use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Models\InventoryAsset;
use App\Models\InventoryAssetEvent;
use App\Models\InventoryCategory;
use App\Models\StaffMember;
use App\Support\Audit;
use App\Support\Folio;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Activos del inventario: herramientas, mobiliario y equipo con responsable, estado e historial. */
class AssetController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize(Permission::InventoryView->value);
        InventoryCategory::ensureDefaults();

        $categoryId = $request->integer('categoria') ?: null;
        $status = (string) $request->query('estado', '');
        $search = trim((string) $request->query('buscar', ''));

        $assets = InventoryAsset::query()
            ->with(['category', 'responsible:id,name'])
            ->when($categoryId, fn ($q) => $q->where('category_id', $categoryId))
            ->when($status !== '', fn ($q) => $q->where('status', $status), fn ($q) => $q->where('status', '!=', 'baja'))
            ->when($search !== '', function ($q) use ($search) {
                $like = '%'.addcslashes($search, '%_\\').'%';
                $q->where(fn ($w) => $w->where('name', 'ilike', $like)->orWhere('folio', 'ilike', $like)->orWhere('serial', 'ilike', $like));
            })
            ->orderBy('folio')
            ->get();

        $all = InventoryAsset::where('status', '!=', 'baja')->get(['status', 'due_on']);

        return Inertia::render('inventario/activos', [
            'assets' => $assets->map->toListArray(),
            'filters' => ['categoria' => $categoryId, 'estado' => $status, 'buscar' => $search],
            'stats' => [
                'total' => $all->count(),
                'en_uso' => $all->where('status', 'en_uso')->count(),
                'prestado' => $all->where('status', 'prestado')->count(),
                'overdue' => $all->filter->isOverdue()->count(),
                'reparacion' => $all->where('status', 'reparacion')->count(),
            ],
            'options' => $this->options(),
        ]);
    }

    public function show(int $asset): Response
    {
        Gate::authorize(Permission::InventoryView->value);

        $a = InventoryAsset::with(['category', 'responsible:id,name'])->findOrFail($asset);
        $events = $a->events()->with(['responsible:id,name', 'user:id,name'])->orderByDesc('date')->orderByDesc('id')->get();

        return Inertia::render('inventario/activo', [
            'asset' => $a->toListArray(),
            'events' => $events->map->toListArray(),
            'options' => $this->options(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize(Permission::InventoryManage->value);

        $data = $this->validated($request);
        $asset = DB::transaction(function () use ($data) {
            $asset = new InventoryAsset($data);
            $asset->folio = Folio::format('inventory_asset', 'INV-', 3);
            $asset->status = 'disponible';
            $asset->save();

            InventoryAssetEvent::create([
                'asset_id' => $asset->id,
                'status' => 'disponible',
                'user_id' => auth()->id(),
                'date' => now()->toDateString(),
                'notes' => 'Alta en el inventario',
            ]);

            return $asset;
        });

        Audit::log('created', $asset, 'registró el activo '.$asset->folio.' "'.$asset->name.'"');
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Activo '.$asset->folio.' registrado.']);

        return back();
    }

    public function update(Request $request, int $asset): RedirectResponse
    {
        Gate::authorize(Permission::InventoryManage->value);

        $a = InventoryAsset::findOrFail($asset);
        $a->fill($this->validated($request));
        $changes = array_keys($a->getDirty());
        $a->save();

        Audit::log('updated', $a, 'actualizó el activo '.$a->folio.' "'.$a->name.'"', ['campos' => $changes]);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Activo actualizado.']);

        return back();
    }

    /** Asignar, prestar, devolver, mandar a reparación o dar de baja. Deja registro en el historial. */
    public function changeStatus(Request $request, int $asset): RedirectResponse
    {
        Gate::authorize(Permission::InventoryManage->value);

        $a = InventoryAsset::findOrFail($asset);
        if ($a->status === 'baja') {
            return back()->withErrors(['status' => 'El activo está dado de baja.']);
        }

        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(InventoryAsset::STATUSES))],
            'responsible_id' => [
                Rule::requiredIf(in_array($request->input('status'), InventoryAsset::NEEDS_RESPONSIBLE, true)),
                'nullable', 'integer',
                Rule::exists('staff_members', 'id')->where('organization_id', current_organization()->id)->where('status', 'activo'),
            ],
            'due_on' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:today'],
            'date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'notes' => [$request->input('status') === 'baja' ? 'required' : 'nullable', 'string', 'max:255'],
        ], [], [
            'status' => 'estado', 'responsible_id' => 'responsable', 'due_on' => 'fecha de devolución',
            'date' => 'fecha', 'notes' => 'observaciones',
        ]);

        $keepsResponsible = in_array($data['status'], InventoryAsset::NEEDS_RESPONSIBLE, true);

        DB::transaction(function () use ($a, $data, $keepsResponsible) {
            $a->forceFill([
                'status' => $data['status'],
                'responsible_id' => $keepsResponsible ? $data['responsible_id'] : null,
                'due_on' => $data['status'] === 'prestado' ? ($data['due_on'] ?? null) : null,
            ])->save();

            InventoryAssetEvent::create([
                'asset_id' => $a->id,
                'status' => $data['status'],
                'responsible_id' => $a->responsible_id,
                'user_id' => auth()->id(),
                'date' => $data['date'],
                'notes' => $data['notes'] ?? null,
            ]);
        });

        $a->load('responsible:id,name');
        Audit::log('updated', $a, 'cambió el activo '.$a->folio.' a "'.InventoryAsset::STATUSES[$a->status].'"'
            .($a->responsible ? ' (responsable: '.$a->responsible->name.')' : ''));
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Estado actualizado.']);

        return back();
    }

    /** @return array<string, mixed> */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category_id' => ['required', 'integer', Rule::exists('inventory_categories', 'id')
                ->where('organization_id', current_organization()->id)
                ->where('kind', 'activo')],
            'serial' => ['nullable', 'string', 'max:255'],
            'value' => ['nullable', 'numeric', 'min:0', 'max:9999999999.99'],
            'acquired_on' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'location' => ['nullable', 'string', 'max:255'],
            'condition' => ['required', Rule::in(array_keys(InventoryAsset::CONDITIONS))],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], [], [
            'name' => 'nombre', 'category_id' => 'categoría', 'serial' => 'número de serie', 'value' => 'valor',
            'acquired_on' => 'fecha de adquisición', 'location' => 'ubicación', 'condition' => 'condición', 'notes' => 'notas',
        ]);
        $data['value'] = $data['value'] ?? 0;

        return $data;
    }

    /** @return array<string, mixed> */
    private function options(): array
    {
        $toOptions = fn (array $map) => collect($map)->map(fn ($label, $value) => ['value' => $value, 'label' => $label])->values();

        return [
            'categories' => InventoryCategory::where('kind', 'activo')->where('active', true)->orderBy('name')->get()
                ->map(fn (InventoryCategory $c) => ['value' => $c->id, 'label' => $c->name]),
            'statuses' => $toOptions(InventoryAsset::STATUSES),
            'conditions' => $toOptions(InventoryAsset::CONDITIONS),
            'staff' => StaffMember::where('status', 'activo')->orderBy('name')->get(['id', 'name'])
                ->map(fn (StaffMember $s) => ['value' => $s->id, 'label' => $s->name]),
        ];
    }
}
