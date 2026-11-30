<?php

namespace App\Http\Controllers\Residentes;

use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Models\Bed;
use App\Models\ResidenceArea;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** Áreas y camas de la residencia, con su ocupación. */
class BedController extends Controller
{
    public function index(): Response
    {
        Gate::authorize(Permission::ResidentsManage->value);

        $areas = ResidenceArea::query()
            ->with(['beds' => fn ($q) => $q->with('occupant:id,bed_id,folio,first_name,last_name,status')])
            ->orderBy('sort_order')->orderBy('name')
            ->get()
            ->map(function (ResidenceArea $area) {
                $beds = $area->beds->sortBy(fn (Bed $b) => sprintf('%010s', $b->label))->values();

                return [
                    'id' => $area->id,
                    'name' => $area->name,
                    'sort_order' => $area->sort_order,
                    'total' => $beds->where('active', true)->count(),
                    'occupied' => $beds->filter(fn (Bed $b) => $b->occupant !== null)->count(),
                    'beds' => $beds->map(fn (Bed $b) => [
                        'id' => $b->id,
                        'label' => $b->label,
                        'active' => $b->active,
                        'occupant' => $b->occupant ? [
                            'id' => $b->occupant->id,
                            'folio' => $b->occupant->folio,
                            'name' => $b->occupant->fullName(),
                        ] : null,
                    ]),
                ];
            });

        return Inertia::render('residentes/camas', [
            'areas' => $areas,
            'summary' => [
                'total' => $areas->sum('total'),
                'occupied' => $areas->sum('occupied'),
            ],
        ]);
    }

    public function storeArea(Request $request): RedirectResponse
    {
        Gate::authorize(Permission::ResidentsManage->value);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120', Rule::unique('residence_areas')->where('organization_id', current_organization()->id)],
            'beds' => ['nullable', 'integer', 'min:0', 'max:100'],
        ], [], ['name' => 'nombre del área', 'beds' => 'número de camas']);

        $area = ResidenceArea::create([
            'name' => $data['name'],
            'sort_order' => (int) ResidenceArea::max('sort_order') + 1,
        ]);

        for ($i = 1; $i <= (int) ($data['beds'] ?? 0); $i++) {
            $area->beds()->create(['label' => (string) $i, 'active' => true]);
        }

        Audit::log('created', $area, "agregó el área {$area->name}");
        Inertia::flash('toast', ['type' => 'success', 'message' => "Área «{$area->name}» agregada."]);

        return back();
    }

    public function updateArea(Request $request, ResidenceArea $area): RedirectResponse
    {
        Gate::authorize(Permission::ResidentsManage->value);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120', Rule::unique('residence_areas')->where('organization_id', current_organization()->id)->ignore($area->id)],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:1000'],
        ], [], ['name' => 'nombre del área']);

        $area->update(['name' => $data['name'], 'sort_order' => $data['sort_order'] ?? $area->sort_order]);

        Audit::log('updated', $area, "actualizó el área {$area->name}");
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Área actualizada.']);

        return back();
    }

    public function destroyArea(ResidenceArea $area): RedirectResponse
    {
        Gate::authorize(Permission::ResidentsManage->value);

        if ($area->beds()->whereHas('occupant')->exists()) {
            throw ValidationException::withMessages(['area' => 'No se puede eliminar un área con camas ocupadas.']);
        }

        $area->delete();

        Audit::log('deleted', null, "eliminó el área {$area->name}");
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Área eliminada.']);

        return back();
    }

    public function storeBed(Request $request): RedirectResponse
    {
        Gate::authorize(Permission::ResidentsManage->value);

        $orgId = current_organization()->id;
        $data = $request->validate([
            'residence_area_id' => ['required', 'integer', Rule::exists('residence_areas', 'id')->where('organization_id', $orgId)],
            'label' => ['required', 'string', 'max:30',
                Rule::unique('beds')->where('organization_id', $orgId)->where('residence_area_id', $request->integer('residence_area_id'))],
        ], [
            'label.unique' => 'Ya existe una cama con esa etiqueta en el área.',
        ], ['residence_area_id' => 'área', 'label' => 'etiqueta de la cama']);

        $bed = Bed::create([...$data, 'active' => true]);

        Audit::log('created', $bed, "agregó la cama {$bed->label}");
        Inertia::flash('toast', ['type' => 'success', 'message' => "Cama {$bed->label} agregada."]);

        return back();
    }

    /** Activar o desactivar (fuera de servicio) una cama. */
    public function updateBed(Request $request, Bed $bed): RedirectResponse
    {
        Gate::authorize(Permission::ResidentsManage->value);

        $data = $request->validate(['active' => ['required', 'boolean']]);

        if (! $data['active'] && $bed->occupant()->exists()) {
            throw ValidationException::withMessages(['bed' => 'La cama está ocupada; primero cambia al residente de cama.']);
        }

        $bed->update(['active' => $data['active']]);

        Audit::log('updated', $bed, ($data['active'] ? 'activó' : 'desactivó')." la cama {$bed->label}");
        Inertia::flash('toast', ['type' => 'success', 'message' => $data['active'] ? 'Cama activada.' : 'Cama fuera de servicio.']);

        return back();
    }

    public function destroyBed(Bed $bed): RedirectResponse
    {
        Gate::authorize(Permission::ResidentsManage->value);

        if ($bed->occupant()->exists()) {
            throw ValidationException::withMessages(['bed' => 'No se puede eliminar una cama ocupada.']);
        }

        $bed->delete();

        Audit::log('deleted', null, "eliminó la cama {$bed->label}");
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Cama eliminada.']);

        return back();
    }
}
