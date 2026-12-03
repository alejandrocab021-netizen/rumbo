<?php

namespace App\Http\Controllers\Personal;

use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Models\Agreement;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Convenios de colaboración con otras instituciones. */
class AgreementController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        Gate::authorize(Permission::StaffManage->value);

        $data = $this->validated($request);
        $agreement = new Agreement(collect($data)->except('document')->all());

        if ($request->hasFile('document')) {
            $this->attach($agreement, $request);
        }

        $agreement->save();

        Audit::log('created', $agreement, "registró el convenio con {$agreement->institution}");
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Convenio registrado.']);

        return to_route('personal.index', ['pestana' => 'convenios']);
    }

    public function update(Request $request, int $agreement): RedirectResponse
    {
        Gate::authorize(Permission::StaffManage->value);

        $model = Agreement::findOrFail($agreement);
        $data = $this->validated($request);
        $model->fill(collect($data)->except(['document', 'remove_document'])->all());

        if ($request->boolean('remove_document') || $request->hasFile('document')) {
            $this->deleteDocument($model);
        }

        if ($request->hasFile('document')) {
            $this->attach($model, $request);
        }

        $changes = array_keys($model->getDirty());
        $model->save();

        Audit::log('updated', $model, "actualizó el convenio con {$model->institution}", ['campos' => $changes]);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Convenio actualizado.']);

        return to_route('personal.index', ['pestana' => 'convenios']);
    }

    public function destroy(int $agreement): RedirectResponse
    {
        Gate::authorize(Permission::StaffManage->value);

        $model = Agreement::findOrFail($agreement);
        Audit::log('deleted', $model, "eliminó el convenio con {$model->institution}");
        $this->deleteDocument($model);
        $model->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Convenio eliminado.']);

        return to_route('personal.index', ['pestana' => 'convenios']);
    }

    public function document(int $agreement): StreamedResponse
    {
        Gate::authorize(Permission::StaffView->value);

        $model = Agreement::findOrFail($agreement);
        abort_if($model->document_path === null || ! Storage::disk('local')->exists($model->document_path), 404);

        Audit::log('exported', $model, "descargó el documento del convenio con {$model->institution}");

        return Storage::disk('local')->download($model->document_path, $model->document_name ?? 'convenio');
    }

    /** @return array<string, mixed> */
    private function validated(Request $request): array
    {
        return $request->validate([
            'institution' => ['required', 'string', 'max:255'],
            'purpose' => ['required', 'string', 'max:2000'],
            'starts_on' => ['required', 'date'],
            'expires_on' => ['required', 'date', 'after_or_equal:starts_on'],
            'document' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,doc,docx', 'max:10240'],
            'remove_document' => ['nullable', 'boolean'],
        ], [], [
            'institution' => 'institución',
            'purpose' => 'objeto del convenio',
            'starts_on' => 'fecha de inicio',
            'expires_on' => 'fecha de vencimiento',
            'document' => 'documento',
        ]);
    }

    private function attach(Agreement $agreement, Request $request): void
    {
        $file = $request->file('document');
        $orgId = current_organization()->id;

        $agreement->document_path = $file->store("organizations/{$orgId}/convenios", 'local') ?: null;
        $agreement->document_name = $file->getClientOriginalName();
    }

    private function deleteDocument(Agreement $agreement): void
    {
        if ($agreement->document_path) {
            Storage::disk('local')->delete($agreement->document_path);
        }

        $agreement->document_path = null;
        $agreement->document_name = null;
    }
}
