<?php

namespace App\Http\Controllers\Organization;

use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Models\AdmissionRequirement;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Catálogo de requisitos de ingreso (Configuración). Se desactivan en vez de borrarse. */
class AdmissionRequirementController extends Controller
{
    public function index(): Response
    {
        Gate::authorize(Permission::SettingsManage->value);
        AdmissionRequirement::ensureDefaults();

        $requirements = AdmissionRequirement::withCount('residentRequirements')
            ->orderBy('sort_order')->orderBy('name')->get();

        return Inertia::render('configuracion/requisitos', [
            'requirements' => $requirements->map(fn (AdmissionRequirement $r) => $r->toListArray() + [
                'uses' => $r->resident_requirements_count,
            ]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize(Permission::SettingsManage->value);
        AdmissionRequirement::ensureDefaults();

        $data = $this->validated($request);
        $requirement = AdmissionRequirement::create($data + [
            'active' => true,
            'sort_order' => $data['sort_order'] ?? ((int) AdmissionRequirement::max('sort_order') + 1),
        ]);

        Audit::log('created', $requirement, 'creó el requisito de ingreso "'.$requirement->name.'"');
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Requisito creado.']);

        return back();
    }

    public function update(Request $request, int $requirement): RedirectResponse
    {
        Gate::authorize(Permission::SettingsManage->value);

        $r = AdmissionRequirement::findOrFail($requirement);
        $data = $this->validated($request, $r);

        $r->fill($data + ['active' => $request->boolean('active', true)]);
        $changes = array_keys($r->getDirty());
        $r->save();

        Audit::log('updated', $r, 'actualizó el requisito de ingreso "'.$r->name.'"', ['campos' => $changes]);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Requisito actualizado.']);

        return back();
    }

    /** @return array{name: string, instructions: string|null, photos_required: int, required: bool, sort_order?: int} */
    private function validated(Request $request, ?AdmissionRequirement $requirement = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80', Rule::unique('admission_requirements', 'name')
                ->where('organization_id', current_organization()->id)
                ->ignore($requirement?->id)],
            'instructions' => ['nullable', 'string', 'max:255'],
            'photos_required' => ['required', 'integer', 'min:1', 'max:6'],
            'required' => ['boolean'],
            'active' => ['boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ], [], [
            'name' => 'nombre',
            'instructions' => 'instrucciones',
            'photos_required' => 'fotos requeridas',
            'sort_order' => 'orden',
        ]);

        $out = [
            'name' => $data['name'],
            'instructions' => $data['instructions'] ?? null,
            'photos_required' => (int) $data['photos_required'],
            'required' => (bool) ($data['required'] ?? false),
        ];
        if (isset($data['sort_order'])) {
            $out['sort_order'] = (int) $data['sort_order'];
        }

        return $out;
    }
}
