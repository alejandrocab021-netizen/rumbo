<?php

namespace App\Http\Controllers\Privacidad;

use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Models\ArcoRequest;
use App\Models\AuditLog;
use App\Models\Consent;
use App\Models\PrivacyNotice;
use App\Models\PrivacySetting;
use App\Models\Resident;
use App\Privacy\AuditLogPresenter;
use App\Privacy\ConsentCompliance;
use App\Support\Audit;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Tablero de Privacidad y datos: indicadores, ARCO, bitácora, aviso y medidas de seguridad. */
class PrivacyController extends Controller
{
    public function index(): Response
    {
        Gate::authorize(Permission::PrivacyView->value);

        $org = current_organization();
        $notice = PrivacyNotice::current();
        $settings = PrivacySetting::forCurrent();

        $members = $org->users()->wherePivot('active', true)->get(['users.id', 'users.two_factor_confirmed_at']);
        $with2fa = $members->filter(fn ($u) => $u->two_factor_confirmed_at !== null)->count();

        $requests = ArcoRequest::query()
            ->with('resident:id,folio,first_name,last_name')
            ->orderByRaw("CASE WHEN status IN ('received','in_process') THEN 0 ELSE 1 END")
            ->orderByRaw("CASE WHEN status IN ('received','in_process') THEN due_on END ASC")
            ->orderByDesc('received_on')
            ->limit(30)
            ->get()
            ->map(fn (ArcoRequest $r) => self::arcoRow($r));

        $missing = ConsentCompliance::missing(10)->map(fn (Resident $r) => [
            'id' => $r->id,
            'folio' => $r->folio,
            'name' => $r->shortName(),
            'missing' => array_map(fn ($t) => Consent::TYPES[$t], ConsentCompliance::missingTypes($r)),
        ]);

        return Inertia::render('privacidad/index', [
            'notice' => $notice ? [
                'id' => $notice->id,
                'version' => $notice->version,
                'published_at' => $notice->published_at?->toIso8601String(),
            ] : null,
            'consents' => ConsentCompliance::summary(),
            'missingConsents' => $missing,
            'arco' => [
                'open' => ArcoRequest::query()->open()->count(),
                'due_soon' => ArcoRequest::query()->dueSoon(3)->count(),
            ],
            'requests' => $requests,
            'logs' => AuditLog::query()->with('user:id,name')->latest('created_at')->latest('id')->limit(6)->get()
                ->map(fn (AuditLog $l) => AuditLogPresenter::present($l)),
            'measures' => [
                'two_factor' => [
                    'enabled' => $with2fa,
                    'total' => $members->count(),
                    'percent' => $members->count() ? (int) round($with2fa * 100 / $members->count()) : 0,
                ],
                'processor_contract_signed' => $settings->processor_contract_signed,
                'legal_review_done' => $settings->legal_review_done,
            ],
            'residents' => Resident::query()->orderBy('folio')->get(['id', 'folio', 'first_name', 'last_name'])
                ->map(fn (Resident $r) => ['id' => $r->id, 'label' => $r->folio.' · '.$r->fullName()]),
        ]);
    }

    /** Casillas editables: contrato de encargo y revisión legal. */
    public function updateMeasures(Request $request): RedirectResponse
    {
        Gate::authorize(Permission::PrivacyManage->value);

        $data = $request->validate([
            'processor_contract_signed' => ['required', 'boolean'],
            'legal_review_done' => ['required', 'boolean'],
        ]);

        $settings = PrivacySetting::forCurrent();
        $settings->fill($data + ['updated_by' => $request->user()->id])->save();

        Audit::log('updated', $settings, 'actualizó las medidas de seguridad de datos personales', $data);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Medidas de seguridad actualizadas.']);

        return back();
    }

    /** Formato de consentimiento para firmar (PDF), opcionalmente prellenado con un residente. */
    public function consentForm(Request $request): \Symfony\Component\HttpFoundation\Response
    {
        Gate::authorize(Permission::PrivacyView->value);

        $orgId = current_organization()->id;
        $data = $request->validate([
            'resident_id' => ['nullable', 'integer', Rule::exists('residents', 'id')->where('organization_id', $orgId)],
        ]);

        $resident = isset($data['resident_id']) ? Resident::query()->findOrFail((int) $data['resident_id']) : null;
        $notice = PrivacyNotice::current();

        Audit::log('exported', $resident, $resident
            ? "descargó el formato de consentimiento de {$resident->folio}"
            : 'descargó el formato de consentimiento en blanco');

        $pdf = Pdf::loadView('pdf.consentimiento', [
            'org' => current_organization(),
            'resident' => $resident,
            'notice' => $notice,
            'types' => Consent::TYPES,
            'required' => Consent::REQUIRED,
        ]);

        return $pdf->download('consentimiento'.($resident ? '-'.$resident->folio : '').'.pdf');
    }

    /** @return array<string, mixed> */
    public static function arcoRow(ArcoRequest $r): array
    {
        return [
            'id' => $r->id,
            'folio' => $r->folio,
            'right' => $r->right,
            'right_label' => ArcoRequest::RIGHTS[$r->right] ?? $r->right,
            'holder' => $r->holderLabel(),
            'received_on' => $r->received_on->toDateString(),
            'due_on' => $r->due_on->toDateString(),
            'days_left' => $r->daysLeft(),
            'due_label' => $r->dueLabel(),
            'status' => $r->status,
            'status_label' => ArcoRequest::STATUSES[$r->status] ?? $r->status,
            'open' => $r->isOpen(),
        ];
    }
}
