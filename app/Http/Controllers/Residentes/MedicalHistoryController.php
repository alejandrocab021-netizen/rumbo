<?php

namespace App\Http\Controllers\Residentes;

use App\Http\Controllers\Controller;
use App\Models\MedicalHistory;
use App\Models\Resident;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

/** Historia médica del residente (alergias y antecedentes). La captura el médico asignado. */
class MedicalHistoryController extends Controller
{
    public function update(Request $request, Resident $resident): RedirectResponse
    {
        Gate::authorize('writeMedical', $resident);

        $text = array_fill_keys(array_keys(MedicalHistory::TEXT_FIELDS), ['nullable', 'string', 'max:5000']);

        $data = $request->validate([
            'blood_type' => ['nullable', Rule::in(MedicalHistory::BLOOD_TYPES)],
            ...$text,
        ], [], [
            'blood_type' => 'grupo sanguíneo',
            ...array_map(fn (string $l) => mb_strtolower($l), MedicalHistory::TEXT_FIELDS),
        ]);

        // Cadenas vacías se guardan como null para no cifrar textos vacíos.
        $data = array_map(fn ($v) => is_string($v) && trim($v) === '' ? null : $v, $data);

        $history = MedicalHistory::updateOrCreate(
            ['resident_id' => $resident->id],
            [...$data, 'updated_by' => $request->user()->id],
        );

        Audit::log($history->wasRecentlyCreated ? 'created' : 'updated', $history,
            "actualizó la historia médica del expediente {$resident->folio}");

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Historia médica actualizada.']);

        return redirect("/residentes/{$resident->id}?tab=medico");
    }
}
