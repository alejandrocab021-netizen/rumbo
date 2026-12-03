<?php

namespace App\Http\Controllers\Privacidad;

use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Models\ArcoRequest;
use App\Models\AuditLog;
use App\Models\Consent;
use App\Models\Resident;
use App\Privacy\ArcoDeadline;
use App\Privacy\AuditLogPresenter;
use App\Support\Audit;
use App\Support\Folio;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Solicitudes de derechos ARCO y revocación del consentimiento. */
class ArcoRequestController extends Controller
{
    public function create(): Response
    {
        Gate::authorize(Permission::PrivacyManage->value);

        return Inertia::render('privacidad/arco/create', [
            ...$this->options(),
            'residents' => Resident::query()->orderBy('folio')->get(['id', 'folio', 'first_name', 'last_name'])
                ->map(fn (Resident $r) => ['id' => $r->id, 'label' => $r->folio.' · '.$r->shortName()]),
            'users' => AuditLogPresenter::members(),
            'today' => ArcoRequest::today()->toDateString(),
            'deadlineDays' => ArcoDeadline::BUSINESS_DAYS,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize(Permission::PrivacyManage->value);

        $org = current_organization();

        $data = $request->validate([
            'right' => ['required', Rule::in(array_keys(ArcoRequest::RIGHTS))],
            'holder_type' => ['required', Rule::in(array_keys(ArcoRequest::HOLDER_TYPES))],
            'resident_id' => ['nullable', 'required_if:holder_type,resident', 'prohibited_unless:holder_type,resident', 'integer',
                Rule::exists('residents', 'id')->where('organization_id', $org->id)],
            'holder_name' => ['nullable', 'required_unless:holder_type,resident', 'string', 'max:255'],
            'channel' => ['required', Rule::in(array_keys(ArcoRequest::CHANNELS))],
            'received_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'assigned_to' => ['required', 'integer',
                Rule::exists('organization_user', 'user_id')->where('organization_id', $org->id)->where('active', true)],
            'description' => ['required', 'string', 'max:5000'],
            'identity_verified' => ['accepted'],
        ], [
            'identity_verified.accepted' => 'Verifica la identidad antes de registrar la solicitud.',
            'description.required' => 'Describe lo que solicita la persona.',
            'resident_id.required_if' => 'Elige al residente titular de los datos.',
            'holder_name.required_unless' => 'Escribe el nombre del titular.',
            'received_on.before_or_equal' => 'La fecha de recepción no puede ser futura.',
        ], [
            'right' => 'derecho que ejerce',
            'holder_type' => 'tipo de titular',
            'resident_id' => 'residente',
            'holder_name' => 'nombre del titular',
            'channel' => 'medio de recepción',
            'received_on' => 'fecha de recepción',
            'assigned_to' => 'responsable de atenderla',
            'description' => 'descripción',
        ]);

        $arco = DB::transaction(fn () => ArcoRequest::create([
            'folio' => Folio::format('arco', 'A-'),
            'right' => $data['right'],
            'holder_type' => $data['holder_type'],
            'resident_id' => $data['holder_type'] === 'resident' ? $data['resident_id'] : null,
            'holder_name' => $data['holder_type'] === 'resident' ? null : $data['holder_name'],
            'channel' => $data['channel'],
            'received_on' => $data['received_on'],
            'assigned_to' => $data['assigned_to'],
            'description' => $data['description'],
            'identity_verified' => true,
            'status' => 'received',
            'created_by' => $request->user()->id,
        ]));

        Audit::log('created', $arco, "registró la solicitud ARCO {$arco->folio} (".mb_strtolower(ArcoRequest::RIGHTS[$arco->right]).')');

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "Solicitud registrada. Folio {$arco->folio}. Fecha límite de respuesta: {$arco->due_on->translatedFormat('j \d\e F')}.",
        ]);

        return redirect("/privacidad/arco/{$arco->id}");
    }

    public function show(int $arco): Response
    {
        Gate::authorize(Permission::PrivacyView->value);

        $model = ArcoRequest::query()->with(['resident', 'assignee:id,name', 'creator:id,name'])->findOrFail($arco);

        Audit::log('viewed', $model, "consultó la solicitud ARCO {$model->folio}");

        $consents = [];
        if ($model->resident) {
            $consents = Consent::query()->where('resident_id', $model->resident->id)
                ->orderBy('type')->get()
                ->map(fn (Consent $c) => [
                    'id' => $c->id,
                    'type' => $c->type,
                    'type_label' => Consent::TYPES[$c->type] ?? $c->type,
                    'granted' => $c->granted,
                    'granted_at' => $c->granted_at?->toIso8601String(),
                    'revoked_at' => $c->revoked_at?->toIso8601String(),
                ])->values()->all();
        }

        return Inertia::render('privacidad/arco/show', [
            'request' => [
                ...PrivacyController::arcoRow($model),
                'holder_type' => $model->holder_type,
                'holder_type_label' => ArcoRequest::HOLDER_TYPES[$model->holder_type] ?? $model->holder_type,
                'resident_id' => $model->resident_id,
                'channel_label' => ArcoRequest::CHANNELS[$model->channel] ?? $model->channel,
                'assignee' => $model->assignee?->name,
                'creator' => $model->creator?->name,
                'description' => $model->description,
                'identity_verified' => $model->identity_verified,
                'response' => $model->response,
                'responded_on' => $model->responded_on?->toDateString(),
                'revoked_consent_type' => $model->revoked_consent_type,
                'consent_revoked_at' => $model->consent_revoked_at?->toIso8601String(),
                'created_at' => $model->created_at?->toIso8601String(),
            ],
            'consents' => $consents,
            'consentTypes' => collect(Consent::TYPES)->map(fn ($label, $value) => compact('value', 'label'))->values(),
            'statuses' => self::pairs(ArcoRequest::STATUSES),
            'history' => AuditLog::query()
                ->where('subject_type', $model->getMorphClass())
                ->where('subject_id', $model->id)
                ->where('action', '!=', 'viewed')
                ->with('user:id,name')
                ->orderByDesc('created_at')->orderByDesc('id')
                ->limit(20)->get()
                ->map(fn ($l) => AuditLogPresenter::present($l)),
        ]);
    }

    /** Cambio de estatus, respuesta y fecha de respuesta. */
    public function update(Request $request, int $arco): RedirectResponse
    {
        Gate::authorize(Permission::PrivacyManage->value);

        $model = ArcoRequest::query()->findOrFail($arco);

        $closing = in_array($request->input('status'), ['attended', 'rejected'], true);

        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(ArcoRequest::STATUSES))],
            'response' => [$closing ? 'required' : 'nullable', 'string', 'max:5000'],
            'responded_on' => [$closing ? 'required' : 'nullable', 'date_format:Y-m-d',
                'after_or_equal:'.$model->received_on->toDateString(), 'before_or_equal:today'],
        ], [
            'response.required' => 'Escribe la respuesta que se comunicó al titular.',
            'responded_on.required' => 'Indica la fecha en que se comunicó la respuesta.',
            'responded_on.after_or_equal' => 'La fecha de respuesta no puede ser anterior a la recepción.',
        ], ['status' => 'estatus', 'response' => 'respuesta', 'responded_on' => 'fecha de respuesta']);

        $before = $model->status;
        $model->fill([
            'status' => $data['status'],
            'response' => $data['response'] ?? null,
            'responded_on' => $data['responded_on'] ?? null,
        ])->save();

        $label = ArcoRequest::STATUSES[$model->status];
        if ($before !== $model->status) {
            Audit::log('status_changed', $model, "cambió la solicitud ARCO {$model->folio} a «{$label}»", [
                'de' => $before, 'a' => $model->status,
            ]);
        } else {
            Audit::log('updated', $model, "actualizó la respuesta de la solicitud ARCO {$model->folio}");
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => "Solicitud {$model->folio}: {$label}."]);

        return back();
    }

    /** Revocación: marca como revocado el consentimiento del residente titular. */
    public function revokeConsent(Request $request, int $arco): RedirectResponse
    {
        Gate::authorize(Permission::PrivacyManage->value);

        $model = ArcoRequest::query()->with('resident')->findOrFail($arco);

        abort_unless($model->right === 'revocation' && $model->resident !== null, 422,
            'Solo las solicitudes de revocación de un residente pueden revocar consentimientos.');

        $data = $request->validate([
            'type' => ['required', Rule::in(array_keys(Consent::TYPES))],
        ], [], ['type' => 'consentimiento']);

        $consents = Consent::query()
            ->where('resident_id', $model->resident->id)
            ->where('type', $data['type'])
            ->where('granted', true)
            ->whereNull('revoked_at')
            ->get();

        if ($consents->isEmpty()) {
            return back()->withErrors(['type' => 'El residente no tiene ese consentimiento vigente.']);
        }

        $label = Consent::TYPES[$data['type']];

        DB::transaction(function () use ($consents, $model, $data) {
            $now = now();
            $consents->each(fn (Consent $c) => $c->update(['revoked_at' => $now]));
            $model->update(['revoked_consent_type' => $data['type'], 'consent_revoked_at' => $now]);
        });

        foreach ($consents as $consent) {
            Audit::log('revoked', $consent, "revocó el consentimiento «{$label}» de {$model->resident->folio} por la solicitud {$model->folio}");
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => "Consentimiento «{$label}» revocado para {$model->resident->folio}."]);

        return back();
    }

    /** @return array<string, mixed> */
    private function options(): array
    {
        return [
            'rights' => self::pairs(ArcoRequest::RIGHTS),
            'holderTypes' => self::pairs(ArcoRequest::HOLDER_TYPES),
            'channels' => self::pairs(ArcoRequest::CHANNELS),
        ];
    }

    /**
     * @param  array<string, string>  $map
     * @return list<array{value: string, label: string}>
     */
    private static function pairs(array $map): array
    {
        return array_values(collect($map)->map(fn ($label, $value) => ['value' => $value, 'label' => $label])->all());
    }
}
