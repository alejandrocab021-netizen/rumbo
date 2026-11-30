<?php

namespace App\Http\Controllers\Privacidad;

use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Models\PrivacyNotice;
use App\Support\Audit;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Versiones del aviso de privacidad: borradores, publicación y PDF. */
class PrivacyNoticeController extends Controller
{
    public function index(): Response
    {
        Gate::authorize(Permission::PrivacyView->value);

        $org = current_organization();
        $current = PrivacyNotice::current();

        return Inertia::render('privacidad/aviso/index', [
            'current' => $current ? [
                ...$this->summary($current),
                'html' => $current->renderedHtml($org),
            ] : null,
            'versions' => PrivacyNotice::query()->with('author:id,name')->orderByDesc('created_at')->orderByDesc('id')->get()
                ->map(fn (PrivacyNotice $n) => $this->summary($n)),
            'suggestedVersion' => PrivacyNotice::suggestVersion(),
            'publicUrl' => url('/aviso-de-privacidad'),
        ]);
    }

    /** Crea un borrador desde la plantilla o desde la versión vigente/más reciente. */
    public function store(Request $request): RedirectResponse
    {
        Gate::authorize(Permission::PrivacyManage->value);

        $orgId = current_organization()->id;
        $data = $request->validate([
            'version' => ['required', 'string', 'max:20', 'regex:/^[A-Za-z0-9._-]+$/',
                Rule::unique('privacy_notices', 'version')->where('organization_id', $orgId)],
            'source' => ['required', Rule::in(['template', 'previous'])],
        ], [
            'version.unique' => 'Ya existe una versión con ese nombre.',
            'version.regex' => 'Usa solo letras, números, guiones o puntos (por ejemplo, 2026-2).',
        ], ['version' => 'versión', 'source' => 'punto de partida']);

        $previous = PrivacyNotice::current()
            ?? PrivacyNotice::query()->latest('created_at')->latest('id')->first();

        $content = $data['source'] === 'previous' && $previous
            ? $previous->content
            : PrivacyNotice::template();

        $notice = PrivacyNotice::create([
            'version' => $data['version'],
            'content' => $content,
            'status' => 'draft',
            'created_by' => $request->user()->id,
        ]);

        Audit::log('created', $notice, "creó el borrador del aviso de privacidad {$notice->version}");

        Inertia::flash('toast', ['type' => 'success', 'message' => "Borrador {$notice->version} creado."]);

        return redirect("/privacidad/aviso/{$notice->id}/editar");
    }

    public function show(int $notice): Response
    {
        Gate::authorize(Permission::PrivacyView->value);

        $model = PrivacyNotice::query()->findOrFail($notice);

        return Inertia::render('privacidad/aviso/show', [
            'notice' => [
                ...$this->summary($model),
                'html' => $model->renderedHtml(current_organization()),
            ],
        ]);
    }

    public function edit(int $notice): Response|RedirectResponse
    {
        Gate::authorize(Permission::PrivacyManage->value);

        $model = PrivacyNotice::query()->findOrFail($notice);

        if (! $model->isDraft()) {
            Inertia::flash('toast', ['type' => 'error', 'message' => 'Un aviso publicado no se edita. Crea una nueva versión.']);

            return redirect("/privacidad/aviso/{$model->id}");
        }

        return Inertia::render('privacidad/aviso/edit', [
            'notice' => [
                ...$this->summary($model),
                'content' => $model->content,
            ],
            'variables' => collect(PrivacyNotice::VARIABLES)->map(fn ($label, $key) => [
                'key' => $key,
                'label' => $label,
                'value' => PrivacyNotice::variablesFor(current_organization())[$key],
            ])->values(),
        ]);
    }

    public function update(Request $request, int $notice): RedirectResponse
    {
        Gate::authorize(Permission::PrivacyManage->value);

        $model = PrivacyNotice::query()->findOrFail($notice);
        abort_unless($model->isDraft(), 403, 'Un aviso publicado no se puede editar.');

        $orgId = current_organization()->id;
        $data = $request->validate([
            'version' => ['required', 'string', 'max:20', 'regex:/^[A-Za-z0-9._-]+$/',
                Rule::unique('privacy_notices', 'version')->where('organization_id', $orgId)->ignore($model->id)],
            'content' => ['required', 'string', 'max:100000'],
        ], ['version.unique' => 'Ya existe una versión con ese nombre.'], ['version' => 'versión', 'content' => 'contenido']);

        $model->fill($data)->save();

        Audit::log('updated', $model, "editó el borrador del aviso de privacidad {$model->version}");

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Borrador guardado.']);

        return back();
    }

    /** Publica un borrador: pasa a vigente y retira la versión anterior. */
    public function publish(Request $request, int $notice): RedirectResponse
    {
        Gate::authorize(Permission::PrivacyManage->value);

        $model = PrivacyNotice::query()->findOrFail($notice);
        abort_unless($model->isDraft(), 403, 'Solo se publican borradores.');

        DB::transaction(function () use ($model, $request) {
            PrivacyNotice::query()->published()->lockForUpdate()->get()->each(function (PrivacyNotice $old) {
                $old->update(['status' => 'retired', 'retired_at' => now()]);
            });

            $model->update([
                'status' => 'published',
                'published_at' => now(),
                'published_by' => $request->user()->id,
            ]);
        });

        Audit::log('published', $model, "publicó el aviso de privacidad {$model->version}");

        Inertia::flash('toast', ['type' => 'success', 'message' => "Aviso {$model->version} publicado. Es la versión vigente."]);

        return redirect("/privacidad/aviso/{$model->id}");
    }

    public function pdf(int $notice): \Symfony\Component\HttpFoundation\Response
    {
        Gate::authorize(Permission::PrivacyView->value);

        $model = PrivacyNotice::query()->findOrFail($notice);

        Audit::log('exported', $model, "descargó el PDF del aviso de privacidad {$model->version}");

        return self::pdfResponse($model);
    }

    public static function pdfResponse(PrivacyNotice $notice): \Symfony\Component\HttpFoundation\Response
    {
        $org = current_organization();

        return Pdf::loadView('pdf.aviso', [
            'org' => $org,
            'notice' => $notice,
            'html' => $notice->renderedHtml($org),
        ])->download("aviso-de-privacidad-{$notice->version}.pdf");
    }

    /** @return array<string, mixed> */
    private function summary(PrivacyNotice $n): array
    {
        return [
            'id' => $n->id,
            'version' => $n->version,
            'status' => $n->status,
            'status_label' => PrivacyNotice::STATUSES[$n->status] ?? $n->status,
            'published_at' => $n->published_at?->toIso8601String(),
            'retired_at' => $n->retired_at?->toIso8601String(),
            'created_at' => $n->created_at?->toIso8601String(),
            'author' => $n->author?->name,
        ];
    }
}
