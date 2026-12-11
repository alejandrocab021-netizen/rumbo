<?php

namespace App\Http\Controllers\Residentes;

use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Models\ClinicalSession;
use App\Models\FinancialMovement;
use App\Models\MonthlyClosure;
use App\Models\Receipt;
use App\Models\Resident;
use App\Models\ResidentAppointment;
use App\Models\ResidentCharge;
use App\Models\ResidentFamilyMember;
use App\Models\ResidentOuting;
use App\Models\ResidentPhoto;
use App\Models\ResidentRequirement;
use App\Models\ToxicologyTest;
use App\Support\Audit;
use App\Support\Finanzas\MontoEnLetras;
use App\Support\Folio;
use App\Support\Ingreso\AdmissionIntake;
use App\Support\Ingreso\MedicalFollowUp;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Ingreso y agenda del expediente: requisitos, fotografías, familiares, valoración médica y
 * seguimientos, examen toxicológico, asuntos externos y cargos a la familia.
 */
class AdmissionController extends Controller
{
    public function show(Request $request, Resident $resident): Response
    {
        Gate::authorize('view', $resident);
        $user = $request->user();

        $canManage = $user->can(Permission::ResidentsManage->value);
        $canClinical = Gate::allows('viewClinical', $resident);
        $canDocs = $canManage || $canClinical;
        $canMedical = Gate::allows('writeMedical', $resident);
        $canFinance = $user->can(Permission::FinanceView->value) || $canManage;
        $canPay = $user->can(Permission::FinanceManage->value);
        $active = $resident->isActive();

        Audit::log('viewed', $resident, "consultó el ingreso y la agenda del expediente {$resident->folio}");

        $resident->load(['familyMembers', 'physician:id,name', 'therapist:id,name']);

        $requirements = $resident->requirements()->with(['photos', 'receiver:id,name', 'requirement:id,photos_required,required,instructions'])
            ->orderBy('id')->get();

        $photos = $canDocs
            ? $resident->photos()->where('kind', 'ingreso')->orderBy('id')->get()
            : collect();

        $appointments = $resident->appointments()->with('therapist:id,name')
            ->whereIn('type', ClinicalSession::MEDICAL_TYPES)
            ->orderByDesc('scheduled_at')->limit(30)->get();

        $tests = $resident->toxicologyTests()->with(['requester:id,name', 'recorder:id,name'])
            ->orderByDesc('scheduled_date')->get();

        $outings = $resident->outings()->orderByDesc('scheduled_at')->limit(30)->get();

        $charges = $canFinance ? $resident->charges()->with('movement.receipt')->orderByDesc('charged_at')->orderByDesc('id')->get() : collect();

        return Inertia::render('residentes/ingreso', [
            'resident' => [
                'id' => $resident->id,
                'folio' => $resident->folio,
                'full_name' => $resident->fullName(),
                'is_active' => $active,
                'admission_date' => $resident->admission_date->toDateString(),
                'planned_discharge_date' => $resident->planned_discharge_date?->toDateString(),
                'physician' => $resident->physician?->name,
                'family' => $resident->familyMembers->map(fn (ResidentFamilyMember $f) => $f->toListArray())->values(),
            ],
            'requirements' => $requirements->map(fn (ResidentRequirement $r) => [
                'id' => $r->id,
                'name' => $r->name,
                'instructions' => $r->requirement?->instructions,
                'required' => (bool) $r->requirement?->required,
                'photos_required' => $r->requirement->photos_required ?? 1,
                'status' => $r->status,
                'status_label' => ResidentRequirement::STATUSES[$r->status] ?? $r->status,
                'delivered_at' => $r->delivered_at?->toDateString(),
                'received_by' => $r->receiver?->name,
                'notes' => $r->notes,
                'photos' => $canDocs ? $r->photos->map(fn (ResidentPhoto $p) => $this->photoArray($resident, $p))->values() : [],
            ])->values(),
            'photos' => $photos->map(fn (ResidentPhoto $p) => $this->photoArray($resident, $p))->values(),
            'photoSlots' => collect(ResidentPhoto::SLOTS)->map(fn ($label, $value) => ['value' => $value, 'label' => $label])->values(),
            'appointments' => $appointments->map(fn (ResidentAppointment $a) => [
                'id' => $a->id,
                'type' => $a->type,
                'type_label' => ClinicalSession::TYPES[$a->type] ?? $a->type,
                'sequence_label' => $a->sequence ? (MedicalFollowUp::SEQUENCE_LABELS[$a->sequence] ?? null) : null,
                'scheduled_at' => $a->scheduled_at->toIso8601String(),
                'date' => $a->scheduled_at->toDateString(),
                'time' => $a->scheduled_at->format('H:i'),
                'status' => $a->status,
                'status_label' => ResidentAppointment::STATUSES[$a->status] ?? $a->status,
                'overdue' => $a->status === 'pendiente' && $a->scheduled_at->lt(now()->startOfDay()),
                'physician' => $a->therapist?->name,
                'session_id' => $a->clinical_session_id,
            ])->values(),
            'tests' => $tests->map(fn (ToxicologyTest $t) => [
                'id' => $t->id,
                'scheduled_date' => $t->scheduled_date->toDateString(),
                'status' => $t->status,
                'status_label' => ToxicologyTest::STATUSES[$t->status] ?? $t->status,
                'overdue' => $t->status === 'pendiente' && $t->scheduled_date->lt(now()->startOfDay()),
                'requested_by' => $t->requester?->name,
                'performed_at' => $t->performed_at?->toDateString(),
                'recorded_by' => $t->recorder?->name,
                // Resultado: dato de salud, solo para quien registra o el personal clínico asignado.
                'result' => $canDocs ? $t->result : null,
                'result_label' => $canDocs && $t->result ? (ToxicologyTest::RESULTS[$t->result] ?? $t->result) : null,
                'substances' => $canDocs ? ($t->substances ?? []) : [],
                'notes' => $canDocs ? $t->notes : null,
                'has_photo' => $canDocs && (bool) $t->photo_path,
            ])->values(),
            'outings' => $outings->map(fn (ResidentOuting $o) => [
                'id' => $o->id,
                'type' => $o->type,
                'type_label' => $o->typeLabel(),
                'scheduled_at' => $o->scheduled_at->toIso8601String(),
                'date' => $o->scheduled_at->toDateString(),
                'time' => $o->scheduled_at->format('H:i'),
                'place' => $o->place,
                'description' => $o->description,
                'companion' => $o->companion,
                'expected_return_at' => $o->expected_return_at?->toIso8601String(),
                'return_date' => $o->expected_return_at?->toDateString(),
                'return_time' => $o->expected_return_at?->format('H:i'),
                'notice_days' => $o->notice_days,
                'status' => $o->status,
                'status_label' => ResidentOuting::STATUSES[$o->status] ?? $o->status,
                'departed_at' => $o->departed_at?->toIso8601String(),
                'returned_at' => $o->returned_at?->toIso8601String(),
            ])->values(),
            'charges' => $charges->map(fn (ResidentCharge $c) => [
                'id' => $c->id,
                'kind_label' => ResidentCharge::KINDS[$c->kind] ?? $c->kind,
                'concept' => $c->concept,
                'amount' => $c->amount,
                'status' => $c->status,
                'status_label' => ResidentCharge::STATUSES[$c->status] ?? $c->status,
                'charged_at' => $c->charged_at->toDateString(),
                'paid_at' => $c->paid_at?->toDateString(),
                'method_label' => $c->payment_method ? (ResidentCharge::METHODS[$c->payment_method] ?? null) : null,
                'reference' => $c->payment_reference,
                'waive_reason' => $c->waive_reason,
                'receipt_id' => $c->movement?->receipt_id,
                'receipt_folio' => $c->movement?->receipt?->formattedFolio(),
                'movement_id' => $c->financial_movement_id,
                'has_voucher' => (bool) $c->movement?->attachment_path,
            ])->values(),
            'balance' => $canFinance ? (string) $charges->where('status', 'pendiente')->sum(fn (ResidentCharge $c) => (float) $c->amount) : null,
            'options' => [
                'outingTypes' => $this->options(ResidentOuting::TYPES),
                'substances' => ResidentController::SUBSTANCES,
                'methods' => $this->options(ResidentCharge::METHODS),
                'medicalTypes' => $this->options(array_intersect_key(ClinicalSession::TYPES, array_flip(ClinicalSession::MEDICAL_TYPES))),
            ],
            'can' => [
                'manage' => $canManage && $active,
                'docs' => $canDocs,
                'medical' => ($canMedical || $canManage) && $active,
                'toxicology' => ($canMedical || $canManage) && $active,
                'finance' => $canFinance,
                'pay' => $canPay,
            ],
            'today' => now()->toDateString(),
        ]);
    }

    // ---- Requisitos y fotografías ----

    public function updateRequirement(Request $request, Resident $resident, int $requirement): RedirectResponse
    {
        $this->authorizeManage($resident);
        $rr = $resident->requirements()->with('requirement')->findOrFail($requirement);

        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(ResidentRequirement::STATUSES))],
            'notes' => ['nullable', 'string', 'max:255'],
            'photos' => ['nullable', 'array', 'max:6'],
            'photos.*' => ['file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:10240'],
        ], [], ['status' => 'estado', 'notes' => 'nota', 'photos' => 'fotos']);

        /** @var list<UploadedFile> $files */
        $files = array_values(array_filter((array) $request->file('photos', []), fn ($f) => $f instanceof UploadedFile));
        $needed = $rr->requirement->photos_required ?? 1;

        if ($data['status'] === 'entregado' && $rr->photos()->count() + count($files) < $needed) {
            throw ValidationException::withMessages(['photos' => "Para marcarlo como entregado sube {$needed} foto(s) del documento."]);
        }

        DB::transaction(function () use ($rr, $data, $files, $request, $resident) {
            AdmissionIntake::storeRequirementPhotos($rr, $files, AdmissionIntake::folder($resident), $request->user()->id);

            $delivered = $data['status'] === 'entregado';
            $rr->fill([
                'status' => $data['status'],
                'notes' => $data['notes'] ?? null,
                'delivered_at' => $delivered ? ($rr->delivered_at ?? now()->toDateString()) : null,
                'received_by' => $delivered ? ($rr->received_by ?? $request->user()->id) : null,
            ])->save();
        });

        Audit::log('updated', $resident, "actualizó el requisito \"{$rr->name}\" del expediente {$resident->folio}", [
            'estado' => $data['status'], 'fotos' => count($files),
        ]);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Requisito actualizado.']);

        return back();
    }

    public function storePhotos(Request $request, Resident $resident): RedirectResponse
    {
        $this->authorizeManage($resident);

        $data = $request->validate([
            'slot' => ['required', Rule::in(array_keys(ResidentPhoto::SLOTS))],
            'files' => ['required', 'array', 'min:1', 'max:10'],
            'files.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
            'description' => ['nullable', 'string', 'max:255'],
        ], [], ['slot' => 'tipo de fotografía', 'files' => 'fotografía']);

        $multiple = in_array($data['slot'], ResidentPhoto::MULTIPLE_SLOTS, true);
        $files = $multiple ? $request->file('files') : [$request->file('files')[0]];

        DB::transaction(function () use ($resident, $data, $files, $multiple, $request) {
            if (! $multiple) {
                // Una sola foto por espacio: la nueva sustituye a la anterior (el archivo se conserva).
                $resident->photos()->where('kind', 'ingreso')->where('slot', $data['slot'])->delete();
            }
            foreach ($files as $file) {
                $path = (string) $file->store(AdmissionIntake::folder($resident), 'local');
                ResidentPhoto::create([
                    'resident_id' => $resident->id, 'kind' => 'ingreso', 'slot' => $data['slot'],
                    'path' => $path, 'description' => $multiple ? ($data['description'] ?? null) : null,
                    'uploaded_by' => $request->user()->id,
                ]);
                if ($data['slot'] === 'rostro') {
                    $resident->update(['photo_path' => $path]);
                }
            }
        });

        Audit::log('updated', $resident, 'agregó fotografías de ingreso ('.ResidentPhoto::SLOTS[$data['slot']].") al expediente {$resident->folio}");
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Fotografía guardada.']);

        return back();
    }

    /** Fotografía de ingreso o de un requisito (disco privado). */
    public function file(Request $request, Resident $resident, int $photo): StreamedResponse
    {
        abort_unless($request->user()->can(Permission::ResidentsManage->value) || Gate::allows('viewClinical', $resident), 403);
        $p = $resident->photos()->findOrFail($photo);
        abort_unless(Storage::disk('local')->exists($p->path), 404);

        Audit::log('viewed', $resident, "consultó una fotografía ({$p->label()}) del expediente {$resident->folio}");

        return Storage::disk('local')->response($p->path, null, ['Cache-Control' => 'private, max-age=300']);
    }

    public function updateFamily(Request $request, Resident $resident): RedirectResponse
    {
        $this->authorizeManage($resident);

        $data = $request->validate([
            'family' => ['nullable', 'array', 'max:'.ResidentFamilyMember::MAX],
            'family.*.name' => ['required', 'string', 'max:160'],
            'family.*.relationship' => ['nullable', 'string', 'max:60'],
            'family.*.phone' => ['nullable', 'string', 'max:30'],
        ], [
            'family.max' => 'Se pueden registrar hasta '.ResidentFamilyMember::MAX.' familiares.',
            'family.*.name.required' => 'Escribe el nombre del familiar.',
        ]);

        DB::transaction(function () use ($resident, $data) {
            $resident->familyMembers()->delete();
            foreach (array_values($data['family'] ?? []) as $i => $f) {
                $resident->familyMembers()->create([
                    'name' => $f['name'], 'relationship' => $f['relationship'] ?? null,
                    'phone' => $f['phone'] ?? null, 'sort_order' => $i,
                ]);
            }
        });

        Audit::log('updated', $resident, "actualizó los familiares designados del expediente {$resident->folio}");
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Familiares actualizados.']);

        return back();
    }

    // ---- Valoración médica y seguimientos ----

    public function storeAppointment(Request $request, Resident $resident): RedirectResponse
    {
        $this->authorizeMedical($resident);

        $data = $request->validate([
            'type' => ['required', Rule::in(ClinicalSession::MEDICAL_TYPES)],
            'date' => ['required', 'date', 'after_or_equal:today'],
            'time' => ['nullable', 'date_format:H:i'],
        ], [], ['type' => 'tipo', 'date' => 'fecha', 'time' => 'hora']);

        $appointment = ResidentAppointment::create([
            'resident_id' => $resident->id,
            'type' => $data['type'],
            'therapist_id' => $resident->physician_id,
            'scheduled_at' => CarbonImmutable::parse($data['date'].' '.($data['time'] ?? null ?: '09:00')),
            'status' => 'pendiente',
        ]);

        Audit::log('created', $resident, 'programó '.mb_strtolower(ClinicalSession::TYPES[$data['type']])." para el expediente {$resident->folio}", [
            'fecha' => $appointment->scheduled_at->toDateTimeString(),
        ]);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Cita médica programada.']);

        return back();
    }

    public function updateAppointment(Request $request, Resident $resident, int $appointment): RedirectResponse
    {
        $this->authorizeMedical($resident);
        $a = $resident->appointments()->whereIn('type', ClinicalSession::MEDICAL_TYPES)->findOrFail($appointment);
        abort_unless($a->status === 'pendiente', 422, 'Solo se pueden mover citas pendientes.');

        $data = $request->validate([
            'action' => ['required', Rule::in(['mover', 'cancelar'])],
            'date' => ['exclude_unless:action,mover', 'required', 'date', 'after_or_equal:today'],
            'time' => ['exclude_unless:action,mover', 'nullable', 'date_format:H:i'],
        ], [], ['date' => 'fecha', 'time' => 'hora']);

        if ($data['action'] === 'cancelar') {
            $a->update(['status' => 'cancelada']);
            $message = 'Cita cancelada.';
        } else {
            $a->update(['scheduled_at' => CarbonImmutable::parse($data['date'].' '.($data['time'] ?? null ?: $a->scheduled_at->format('H:i')))]);
            $message = 'Cita movida al '.$a->scheduled_at->translatedFormat('j \d\e F').'.';
        }

        Audit::log('updated', $resident, ($data['action'] === 'cancelar' ? 'canceló' : 'reprogramó')." una cita médica del expediente {$resident->folio}");
        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return back();
    }

    // ---- Examen toxicológico ----

    public function storeTest(Request $request, Resident $resident): RedirectResponse
    {
        $this->authorizeMedical($resident);

        $data = $request->validate([
            'scheduled_date' => ['required', 'date', 'after_or_equal:today'],
        ], [], ['scheduled_date' => 'fecha']);

        ToxicologyTest::create([
            'resident_id' => $resident->id,
            'scheduled_date' => $data['scheduled_date'],
            'status' => 'pendiente',
            'requested_by' => $request->user()->id,
        ]);

        Audit::log('created', $resident, "programó un examen toxicológico para el expediente {$resident->folio}", ['fecha' => $data['scheduled_date']]);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Examen toxicológico programado.']);

        return back();
    }

    public function recordTest(Request $request, Resident $resident, int $test): RedirectResponse
    {
        $this->authorizeMedical($resident);
        $t = $resident->toxicologyTests()->findOrFail($test);

        if ($t->status !== 'pendiente') {
            throw ValidationException::withMessages(['result' => 'Este examen ya tiene resultado o fue cancelado.']);
        }

        $data = $request->validate([
            'result' => ['required', Rule::in(array_keys(ToxicologyTest::RESULTS))],
            'performed_at' => ['required', 'date', 'before_or_equal:today'],
            'substances' => ['exclude_unless:result,positivo', 'required', 'array', 'min:1'],
            'substances.*' => [Rule::in(ResidentController::SUBSTANCES)],
            'notes' => ['nullable', 'string', 'max:2000'],
            'photo' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:10240'],
        ], [
            'substances.required' => 'Marca las sustancias que salieron positivas.',
        ], ['result' => 'resultado', 'performed_at' => 'fecha de aplicación', 'photo' => 'foto del resultado']);

        DB::transaction(function () use ($t, $data, $request, $resident) {
            $t->fill([
                'status' => 'realizado',
                'result' => $data['result'],
                'performed_at' => $data['performed_at'],
                'substances' => $data['result'] === 'positivo' ? array_values($data['substances'] ?? []) : null,
                'notes' => $data['notes'] ?? null,
                'recorded_by' => $request->user()->id,
            ]);
            if ($request->hasFile('photo')) {
                $t->photo_path = (string) $request->file('photo')->store(AdmissionIntake::folder($resident), 'local');
            }
            $t->save();

            ResidentCharge::chargeDefault($resident, 'toxicologico', [
                'toxicology_test_id' => $t->id,
                'charged_at' => $data['performed_at'],
            ]);
        });

        Audit::log('updated', $resident, "registró el resultado de un examen toxicológico del expediente {$resident->folio}");
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Resultado registrado.']);

        return back();
    }

    public function cancelTest(Request $request, Resident $resident, int $test): RedirectResponse
    {
        $this->authorizeMedical($resident);
        $t = $resident->toxicologyTests()->where('status', 'pendiente')->findOrFail($test);
        $t->update(['status' => 'cancelado']);

        Audit::log('updated', $resident, "canceló un examen toxicológico del expediente {$resident->folio}");
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Examen cancelado.']);

        return back();
    }

    public function testPhoto(Request $request, Resident $resident, int $test): StreamedResponse
    {
        abort_unless($request->user()->can(Permission::ResidentsManage->value) || Gate::allows('viewClinical', $resident), 403);
        $t = $resident->toxicologyTests()->findOrFail($test);
        abort_unless($t->photo_path && Storage::disk('local')->exists($t->photo_path), 404);

        Audit::log('viewed', $resident, "consultó el resultado de un examen toxicológico del expediente {$resident->folio}");

        return Storage::disk('local')->response($t->photo_path, null, ['Cache-Control' => 'private, max-age=300']);
    }

    // ---- Asuntos externos ----

    public function storeOuting(Request $request, Resident $resident): RedirectResponse
    {
        $this->authorizeManage($resident);
        $data = $this->validatedOuting($request);

        ResidentOuting::create([...$data, 'resident_id' => $resident->id, 'status' => 'pendiente', 'created_by' => $request->user()->id]);

        Audit::log('created', $resident, "programó un asunto externo para el expediente {$resident->folio}");
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Asunto externo programado. El sistema avisará '.$data['notice_days'].' día(s) antes.']);

        return back();
    }

    public function updateOuting(Request $request, Resident $resident, int $outing): RedirectResponse
    {
        $this->authorizeManage($resident);
        $o = $resident->outings()->whereIn('status', ['pendiente', 'fuera'])->findOrFail($outing);

        $o->update($this->validatedOuting($request, true));

        Audit::log('updated', $resident, "actualizó un asunto externo del expediente {$resident->folio}");
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Asunto externo actualizado.']);

        return back();
    }

    /** Salida, regreso o cancelación de un asunto externo. */
    public function outingStatus(Request $request, Resident $resident, int $outing): RedirectResponse
    {
        $this->authorizeManage($resident);
        $o = $resident->outings()->findOrFail($outing);

        $data = $request->validate(['action' => ['required', Rule::in(['salida', 'regreso', 'cancelar'])]]);

        $allowed = [
            'salida' => ['pendiente'],
            'regreso' => ['pendiente', 'fuera'],
            'cancelar' => ['pendiente'],
        ][$data['action']];
        if (! in_array($o->status, $allowed, true)) {
            throw ValidationException::withMessages(['action' => 'Ese cambio ya no aplica a este asunto.']);
        }

        if ($data['action'] === 'salida') {
            $o->update(['status' => 'fuera', 'departed_at' => now()]);
        } elseif ($data['action'] === 'regreso') {
            $o->update(['status' => 'realizado', 'departed_at' => $o->departed_at ?? now(), 'returned_at' => now()]);
        } else {
            $o->update(['status' => 'cancelado']);
        }

        $label = ['salida' => 'la salida', 'regreso' => 'el regreso', 'cancelar' => 'la cancelación'][$data['action']];
        Audit::log('updated', $resident, "registró {$label} de un asunto externo del expediente {$resident->folio}");
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Asunto externo actualizado.']);

        return back();
    }

    // ---- Cargos y pagos ----

    /** Cambiar el monto de un cargo pendiente o condonarlo. */
    public function updateCharge(Request $request, Resident $resident, int $charge): RedirectResponse
    {
        Gate::authorize(Permission::FinanceManage->value);
        $c = $resident->charges()->where('status', 'pendiente')->findOrFail($charge);

        $data = $request->validate([
            'action' => ['required', Rule::in(['monto', 'condonar'])],
            'amount' => ['exclude_unless:action,monto', 'required', 'numeric', 'gt:0', 'max:999999'],
            'reason' => ['exclude_unless:action,condonar', 'required', 'string', 'min:5', 'max:255'],
        ], [], ['amount' => 'monto', 'reason' => 'motivo']);

        if ($data['action'] === 'monto') {
            $c->update(['amount' => number_format((float) $data['amount'], 2, '.', '')]);
            $message = 'Monto actualizado.';
        } else {
            $c->update(['status' => 'condonado', 'waive_reason' => $data['reason']]);
            $message = 'Cargo condonado.';
        }

        Audit::log('updated', $resident, ($data['action'] === 'monto' ? 'cambió el monto de' : 'condonó')." un cargo del expediente {$resident->folio}");
        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return back();
    }

    /**
     * Pago de un cargo: depósito bancario (comprobante obligatorio) o efectivo. Siempre genera
     * el ingreso en Finanzas y su recibo con folio, ligado al residente.
     */
    public function payCharge(Request $request, Resident $resident, int $charge): RedirectResponse
    {
        Gate::authorize(Permission::FinanceManage->value);
        $c = $resident->charges()->where('status', 'pendiente')->findOrFail($charge);

        $data = $request->validate([
            'method' => ['required', Rule::in(array_keys(ResidentCharge::METHODS))],
            'date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'payer' => ['required', 'string', 'max:255'],
            'reference' => ['nullable', 'string', 'max:80'],
            'voucher' => ['exclude_unless:method,deposito', 'required', 'file', 'mimes:jpg,jpeg,png,webp,heic,pdf', 'max:10240'],
        ], [
            'voucher.required' => 'Adjunta el comprobante del depósito.',
            'date.before_or_equal' => 'La fecha no puede ser futura.',
        ], ['method' => 'forma de pago', 'date' => 'fecha de pago', 'payer' => 'quién paga', 'reference' => 'referencia', 'voucher' => 'comprobante']);

        $date = CarbonImmutable::parse($data['date']);
        if (MonthlyClosure::isClosed($date->year, $date->month)) {
            throw ValidationException::withMessages([
                'date' => 'El mes de '.MonthlyClosure::monthLabel($date->year, $date->month).' está cerrado; registra el pago con otra fecha.',
            ]);
        }

        $receipt = DB::transaction(function () use ($c, $data, $request, $resident) {
            $org = current_organization();
            $concept = $c->concept.($data['method'] === 'deposito' ? ' (depósito'.(filled($data['reference'] ?? null) ? ' ref. '.$data['reference'] : '').')' : ' (efectivo)');

            $receipt = Receipt::create([
                'folio' => Folio::next('receipt', (int) $org->receipt_start_folio),
                'date' => $data['date'],
                'received_from' => $data['payer'],
                'amount' => $c->amount,
                'amount_words' => MontoEnLetras::pesos($c->amount),
                'concept' => mb_substr($concept, 0, 255),
                'legend' => $org->receipt_legend,
                'issued_by' => $request->user()->id,
            ]);

            $movement = FinancialMovement::create([
                'type' => 'ingreso',
                'amount' => $c->amount,
                'date' => $data['date'],
                'category' => 'servicios_medicos',
                'concept' => mb_substr($concept, 0, 255),
                'party' => $data['payer'],
                'resident_id' => $resident->id,
                'voucher_type' => 'recibo',
                'receipt_id' => $receipt->id,
                'created_by' => $request->user()->id,
            ]);

            if ($data['method'] === 'deposito' && $request->hasFile('voucher')) {
                $file = $request->file('voucher');
                $movement->update([
                    'attachment_path' => $file->store('finanzas/'.$movement->organization_id.'/comprobantes', 'local'),
                    'attachment_name' => mb_substr($file->getClientOriginalName(), 0, 255),
                ]);
            }

            $c->update([
                'status' => 'pagado',
                'payment_method' => $data['method'],
                'payment_reference' => $data['reference'] ?? null,
                'paid_at' => $data['date'],
                'financial_movement_id' => $movement->id,
            ]);

            Audit::log('created', $movement, 'registró el pago de un cargo de $'.number_format((float) $c->amount, 2)." del expediente {$resident->folio}", [
                'forma' => $data['method'],
            ]);
            Audit::log('issued', $receipt, 'emitió el recibo simple '.$receipt->formattedFolio());

            return $receipt;
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Pago registrado. Se generó el recibo No. '.$receipt->formattedFolio().'.']);

        return back();
    }

    // ---------------------------------------------------------------------

    private function authorizeManage(Resident $resident): void
    {
        Gate::authorize(Permission::ResidentsManage->value);
        abort_unless($resident->isActive(), 422, 'El residente ya egresó.');
    }

    /** Citas médicas y toxicológicos: el médico asignado o Administración. */
    private function authorizeMedical(Resident $resident): void
    {
        abort_unless(
            Gate::allows('writeMedical', $resident)
            || (request()->user()?->can(Permission::ResidentsManage->value) && $resident->isActive()),
            403,
        );
    }

    /** @return array<string, mixed> */
    private function validatedOuting(Request $request, bool $editing = false): array
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(array_keys(ResidentOuting::TYPES))],
            'date' => ['required', 'date', $editing ? 'date' : 'after_or_equal:today'],
            'time' => ['required', 'date_format:H:i'],
            'place' => ['nullable', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:2000'],
            'companion' => ['nullable', 'string', 'max:160'],
            'return_date' => ['nullable', 'date', 'after_or_equal:date'],
            'return_time' => ['nullable', 'required_with:return_date', 'date_format:H:i'],
            'notice_days' => ['required', 'integer', Rule::in([1, 2])],
        ], [], [
            'type' => 'tipo', 'date' => 'fecha', 'time' => 'hora', 'place' => 'lugar', 'description' => 'descripción',
            'companion' => 'quién acompaña', 'return_date' => 'fecha de regreso', 'return_time' => 'hora de regreso',
            'notice_days' => 'aviso',
        ]);

        return [
            'type' => $data['type'],
            'scheduled_at' => CarbonImmutable::parse($data['date'].' '.$data['time']),
            'place' => $data['place'] ?? null,
            'description' => $data['description'] ?? null,
            'companion' => $data['companion'] ?? null,
            'expected_return_at' => ! empty($data['return_date'])
                ? CarbonImmutable::parse($data['return_date'].' '.$data['return_time'])
                : null,
            'notice_days' => (int) $data['notice_days'],
        ];
    }

    /** @return array<string, mixed> */
    private function photoArray(Resident $resident, ResidentPhoto $p): array
    {
        return [
            'id' => $p->id,
            'slot' => $p->slot,
            'label' => $p->label(),
            'description' => $p->description,
            'url' => "/residentes/{$resident->id}/ingreso/archivos/{$p->id}",
            'is_pdf' => str_ends_with(strtolower($p->path), '.pdf'),
        ];
    }

    /**
     * @param  array<string, string>  $map
     * @return list<array{value: string, label: string}>
     */
    private function options(array $map): array
    {
        return array_values(collect($map)->map(fn (string $label, string $value) => ['value' => $value, 'label' => $label])->all());
    }
}
