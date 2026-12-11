<?php

namespace App\Http\Controllers\Organization;

use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

/** Configuración del centro: identidad, contacto, privacidad, recibos y módulos. */
class SettingsController extends Controller
{
    public function edit(): Response
    {
        Gate::authorize(Permission::SettingsManage->value);

        $org = current_organization();

        return Inertia::render('configuracion/edit', [
            'settings' => [
                ...$org->only([
                    'name', 'short_name', 'system_name', 'legal_name', 'phone', 'email', 'website',
                    'rfc', 'address', 'city', 'state', 'postal_code', 'privacy_officer', 'privacy_email',
                    'receipt_start_folio', 'receipt_legend', 'beds_total',
                    'price_medical_assessment', 'price_medical_followup', 'price_toxicology',
                ]),
                'logo_url' => $org->logoUrl(),
                'modules' => $org->moduleMap(),
            ],
            'moduleLabels' => config('rumbo.modules'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        Gate::authorize(Permission::SettingsManage->value);

        $org = current_organization();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'short_name' => ['nullable', 'string', 'max:60'],
            'system_name' => ['nullable', 'string', 'max:80'],
            'legal_name' => ['nullable', 'string', 'max:255'],
            'logo' => ['nullable', 'file', 'mimes:png,jpg,jpeg,svg', 'max:2048'],
            'remove_logo' => ['boolean'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'website' => ['nullable', 'url', 'max:255'],
            'rfc' => ['nullable', 'string', 'min:12', 'max:13'],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:120'],
            'state' => ['nullable', 'string', 'max:120'],
            'postal_code' => ['nullable', 'digits:5'],
            'privacy_officer' => ['nullable', 'string', 'max:255'],
            'privacy_email' => ['nullable', 'email', 'max:255'],
            'receipt_start_folio' => ['required', 'integer', 'min:1'],
            'receipt_legend' => ['nullable', 'string', 'max:500'],
            'beds_total' => ['required', 'integer', 'min:0', 'max:1000'],
            'price_medical_assessment' => ['nullable', 'numeric', 'min:0', 'max:999999'],
            'price_medical_followup' => ['nullable', 'numeric', 'min:0', 'max:999999'],
            'price_toxicology' => ['nullable', 'numeric', 'min:0', 'max:999999'],
            'modules' => ['array'],
            'modules.*' => ['boolean'],
        ], [], [
            'name' => 'nombre del centro',
            'system_name' => 'nombre del sistema',
            'postal_code' => 'código postal',
            'receipt_start_folio' => 'folio inicial de recibos',
            'beds_total' => 'camas disponibles',
            'price_medical_assessment' => 'precio de la valoración médica',
            'price_medical_followup' => 'precio de la consulta de seguimiento',
            'price_toxicology' => 'precio del examen toxicológico',
        ]);

        if ($request->boolean('remove_logo') && $org->logo_path) {
            Storage::disk('public')->delete($org->logo_path);
            $org->logo_path = null;
        }

        if ($request->hasFile('logo')) {
            if ($org->logo_path) {
                Storage::disk('public')->delete($org->logo_path);
            }
            $org->logo_path = $request->file('logo')->store("organizations/{$org->id}", 'public');
        }

        $modules = collect(array_keys(config('rumbo.modules')))
            ->mapWithKeys(fn (int|string $m) => [(string) $m => (bool) ($data['modules'][$m] ?? false)])
            ->all();

        $org->fill(array_diff_key($data, array_flip(['logo', 'remove_logo', 'modules'])));
        $org->modules = $modules;
        $changes = array_keys($org->getDirty());
        $org->save();

        Audit::log('updated', $org, 'actualizó la configuración del centro', ['campos' => $changes]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Configuración guardada. Los cambios se aplican a todo el centro.']);

        return back();
    }
}
