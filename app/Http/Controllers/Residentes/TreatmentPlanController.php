<?php

namespace App\Http\Controllers\Residentes;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Residentes\Concerns\ResolvesClinicalStaff;
use App\Models\Resident;
use App\Models\TreatmentPlanItem;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

/** Elementos del plan de tratamiento (personal clínico asignado). */
class TreatmentPlanController extends Controller
{
    use ResolvesClinicalStaff;

    public function store(Request $request, Resident $resident): RedirectResponse
    {
        Gate::authorize('writeClinical', $resident);

        $item = $resident->planItems()->create($this->validated($request));

        Audit::log('created', $item, "agregó {$this->label($item)} al plan del expediente {$resident->folio}");
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Se agregó al plan de tratamiento.']);

        return back();
    }

    public function update(Request $request, Resident $resident, TreatmentPlanItem $item): RedirectResponse
    {
        abort_unless($item->resident_id === $resident->id, 404);
        Gate::authorize('writeClinical', $resident);

        $item->update($this->validated($request));

        Audit::log('updated', $item, "actualizó {$this->label($item)} en el plan del expediente {$resident->folio}");
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Plan de tratamiento actualizado.']);

        return back();
    }

    public function destroy(Resident $resident, TreatmentPlanItem $item): RedirectResponse
    {
        abort_unless($item->resident_id === $resident->id, 404);
        Gate::authorize('writeClinical', $resident);

        $item->delete();

        Audit::log('deleted', $resident, "quitó {$this->label($item)} del plan del expediente {$resident->folio}");
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Se quitó del plan de tratamiento.']);

        return back();
    }

    /** @return array<string, mixed> */
    private function validated(Request $request): array
    {
        return $request->validate([
            'therapy_type' => ['required', Rule::in(array_keys(TreatmentPlanItem::TYPES))],
            'responsible_id' => ['nullable', 'integer', Rule::in($this->staff()->pluck('id')->all())],
            'frequency' => ['required', 'string', 'max:120'],
            'status' => ['required', Rule::in(array_keys(TreatmentPlanItem::STATUSES))],
        ], [], [
            'therapy_type' => 'tipo de terapia',
            'responsible_id' => 'responsable',
            'frequency' => 'frecuencia',
            'status' => 'estatus',
        ]);
    }

    private function label(TreatmentPlanItem $item): string
    {
        return mb_strtolower(TreatmentPlanItem::TYPES[$item->therapy_type] ?? $item->therapy_type);
    }
}
