<?php

namespace App\Http\Controllers\Residentes;

use App\Enums\Permission;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Residentes\Concerns\ResolvesClinicalStaff;
use App\Models\AdmissionRequirement;
use App\Models\Bed;
use App\Models\ClinicalSession;
use App\Models\Consent;
use App\Models\MedicalAssessment;
use App\Models\MedicalHistory;
use App\Models\MedicationAdministration;
use App\Models\Prescription;
use App\Models\PrivacyNotice;
use App\Models\Resident;
use App\Models\ResidentAppointment;
use App\Models\ResidentFamilyMember;
use App\Models\ResidentPhoto;
use App\Models\TreatmentPlanItem;
use App\Models\User;
use App\Support\Audit;
use App\Support\Folio;
use App\Support\Ingreso\AdmissionIntake;
use App\Support\Inventario\Dispensing;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Listado, ingreso, expediente, asignación y egreso de residentes. */
class ResidentController extends Controller
{
    use ResolvesClinicalStaff;

    public const SUBSTANCES = ['Alcohol', 'Cannabis', 'Estimulantes', 'Opioides', 'Inhalables', 'Otra o varias'];

    /** Finalidades voluntarias del aviso de privacidad (detalle del consentimiento voluntary_purposes). */
    public const VOLUNTARY_PURPOSES = [
        'family_followup' => 'Seguimiento con su familiar',
        'events' => 'Invitaciones a eventos',
        'statistics' => 'Estadísticas sin datos que lo identifiquen',
        'donations' => 'Comunicaciones de donativos',
    ];

    public const DEFAULT_NOTICE_VERSION = '2026-1';

    /** Meses entre el ingreso y la salida programada, por defecto. */
    public const DISCHARGE_MONTHS = 6;

    private ?string $noticeVersion = null;

    private const TABS = [
        'activos' => ['valoracion', 'tratamiento'],
        'valoracion' => ['valoracion'],
        'tratamiento' => ['tratamiento'],
        'egresados' => ['egresado', 'baja'],
    ];

    public function index(Request $request): Response
    {
        Gate::authorize(Permission::ResidentsView->value);

        $tab = array_key_exists((string) $request->query('estatus'), self::TABS) ? (string) $request->query('estatus') : 'activos';
        $search = trim((string) $request->query('q', ''));

        $base = Resident::query()->when($search !== '', function (Builder $q) use ($search) {
            $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $search).'%';
            $q->where(fn (Builder $w) => $w
                ->whereRaw("(first_name || ' ' || last_name) ILIKE ?", [$like])
                ->orWhere('folio', 'ILIKE', $like));
        });

        $counts = collect(self::TABS)->map(fn (array $statuses) => (clone $base)->whereIn('status', $statuses)->count());

        $residents = (clone $base)
            ->whereIn('status', self::TABS[$tab])
            ->with([
                'area:id,name', 'bed:id,label', 'therapist:id,name',
                'planItems' => fn ($q) => $q->where('status', 'activa')->orderBy('id'),
                'appointments' => fn ($q) => $q->where('status', 'pendiente')
                    ->where('scheduled_at', '>=', now()->startOfDay())->orderBy('scheduled_at'),
            ])
            ->orderByDesc('admission_date')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (Resident $r) => [
                'id' => $r->id,
                'folio' => $r->folio,
                'name' => $r->fullName(),
                'area' => $r->area?->name,
                'bed' => $r->bed?->label,
                'admission_date' => $r->admission_date->toDateString(),
                'program' => $this->programSummary($r),
                'week' => $r->programWeek(),
                'weeks' => $r->program_weeks,
                'therapist' => $r->therapist?->name,
                'status' => $r->status,
                'status_label' => Resident::STATUSES[$r->status] ?? $r->status,
                'next_session' => $r->appointments->first()?->scheduled_at?->toIso8601String(),
            ]);

        return Inertia::render('residentes/index', [
            'residents' => $residents,
            'counts' => $counts,
            'filters' => ['estatus' => $tab, 'q' => $search],
        ]);
    }

    public function create(): Response
    {
        Gate::authorize(Permission::AdmissionsCreate->value);
        AdmissionRequirement::ensureDefaults();

        $beds = Bed::query()->free()->with('area:id,name,sort_order')->get()
            ->sortBy(fn (Bed $b) => sprintf('%05d-%s-%010s', $b->area->sort_order ?? 0, $b->area?->name, $b->label))
            ->map(fn (Bed $b) => ['value' => $b->id, 'label' => $b->displayName()])
            ->values();

        return Inertia::render('residentes/create', [
            'beds' => $beds,
            'therapists' => $this->staffOptions(),
            'physicians' => $this->staffOptions([Role::Medico]),
            'admissionTypes' => $this->options(Resident::ADMISSION_TYPES),
            'substances' => self::SUBSTANCES,
            'purposes' => $this->options(self::VOLUNTARY_PURPOSES),
            'noticeVersion' => $this->noticeVersion(),
            'today' => now()->toDateString(),
            'requirements' => AdmissionRequirement::query()->where('active', true)
                ->orderBy('sort_order')->orderBy('name')->get()
                ->map(fn (AdmissionRequirement $r) => $r->toListArray())->values(),
            'photoSlots' => collect(ResidentPhoto::SLOTS)->map(fn (string $label, string $key) => [
                'value' => $key,
                'label' => $label,
                'required' => $key === 'rostro',
                'multiple' => in_array($key, ResidentPhoto::MULTIPLE_SLOTS, true),
            ])->values(),
            'familyMax' => ResidentFamilyMember::MAX,
            'dischargeMonths' => self::DISCHARGE_MONTHS,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize(Permission::AdmissionsCreate->value);
        AdmissionRequirement::ensureDefaults();

        $orgId = current_organization()->id;
        $catalog = AdmissionRequirement::query()->where('active', true)->orderBy('sort_order')->get()->keyBy('id');
        $therapistIds = $this->staff()->pluck('id')->all();
        $physicianIds = $this->staff([Role::Medico])->pluck('id')->all();

        $request->merge(['curp' => strtoupper(trim((string) $request->input('curp'))) ?: null]);

        $data = $request->validate([
            'first_name' => ['required', 'string', 'max:120'],
            'last_name' => ['required', 'string', 'max:120'],
            'birth_date' => ['nullable', 'date', 'before:today'],
            'sex' => ['nullable', Rule::in(['M', 'F'])],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+()\s.-]{7,30}$/'],
            'email' => ['nullable', 'string', 'email', 'max:160'],
            'curp' => ['nullable', 'string', 'regex:'.Resident::CURP_PATTERN],
            'photo' => ['required', 'image', 'mimes:jpg,jpeg,png', 'max:5120'],
            'photos' => ['nullable', 'array:'.implode(',', array_keys(ResidentPhoto::SLOTS))],
            'photos.senas' => ['nullable', 'array', 'max:10'],
            'photos.senas.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
            'photos_description' => ['nullable', 'string', 'max:255'],
            ...collect(ResidentPhoto::SLOTS)->except(['rostro', 'senas'])
                ->mapWithKeys(fn ($label, $slot) => ["photos.{$slot}" => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240']])->all(),
            'requirements' => ['nullable', 'array'],
            'requirements.*.status' => ['nullable', Rule::in(['pendiente', 'no_aplica'])],
            'requirements.*.photos' => ['nullable', 'array', 'max:6'],
            'requirements.*.photos.*' => ['file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:10240'],
            'address' => ['nullable', 'array:'.implode(',', array_keys(Resident::ADDRESS_FIELDS))],
            'address.*' => ['nullable', 'string', 'max:120'],
            'address.postal_code' => ['nullable', 'regex:/^\d{5}$/'],
            'admission_type' => ['required', Rule::in(array_keys(Resident::ADMISSION_TYPES))],
            'admission_date' => ['required', 'date', 'before_or_equal:'.now()->addDays(7)->toDateString()],
            'status' => ['required', Rule::in(['valoracion', 'tratamiento'])],
            'bed_id' => ['nullable', 'integer', Rule::exists('beds', 'id')->where('organization_id', $orgId)->where('active', true)],
            'primary_substance' => ['nullable', Rule::in(self::SUBSTANCES)],
            'therapist_id' => ['nullable', 'integer', Rule::in($therapistIds)],
            'physician_id' => ['nullable', 'integer', Rule::in($physicianIds)],
            'monthly_fee' => ['nullable', 'numeric', 'min:0', 'max:999999'],
            'planned_discharge_date' => ['nullable', 'date', 'after:admission_date'],
            'admission_reason' => ['nullable', 'string', 'max:5000'],
            'family' => ['nullable', 'array', 'max:'.ResidentFamilyMember::MAX],
            'family.*.name' => ['required', 'string', 'max:160'],
            'family.*.relationship' => ['nullable', 'string', 'max:60'],
            'family.*.phone' => ['nullable', 'string', 'max:30'],
            'medical_date' => ['required', 'date', 'after_or_equal:admission_date'],
            'medical_time' => ['nullable', 'date_format:H:i'],
            'toxicology_date' => ['required', 'date', 'after_or_equal:admission_date'],
            'consent_privacy' => ['accepted'],
            'consent_sensitive' => ['accepted'],
            'purposes' => ['nullable', 'array'],
            'purposes.*' => ['boolean'],
            'share_family' => ['boolean'],
            'signature' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ], [
            'first_name.required' => 'Escribe el nombre del residente.',
            'last_name.required' => 'Escribe los apellidos.',
            'consent_privacy.accepted' => 'Marca los dos consentimientos obligatorios para continuar.',
            'consent_sensitive.accepted' => 'Marca los dos consentimientos obligatorios para continuar.',
            'family.*.name.required' => 'Escribe el nombre del familiar.',
            'family.max' => 'Se pueden registrar hasta '.ResidentFamilyMember::MAX.' familiares.',
            'photo.required' => 'Toma o sube la fotografía del rostro: es obligatoria.',
            'medical_date.required' => 'Programa la fecha de la valoración médica.',
            'toxicology_date.required' => 'Programa la fecha del examen toxicológico.',
            'phone.regex' => 'Escribe un teléfono válido: solo números, espacios, guiones o +.',
            'curp.regex' => 'La CURP no tiene un formato válido. Revisa los 18 caracteres.',
            'address.postal_code.regex' => 'El código postal debe tener 5 dígitos.',
        ], [
            'first_name' => 'nombre',
            'last_name' => 'apellidos',
            'birth_date' => 'fecha de nacimiento',
            'phone' => 'teléfono',
            'email' => 'correo electrónico',
            'curp' => 'CURP',
            'photo' => 'fotografía del rostro',
            ...collect(Resident::ADDRESS_FIELDS)->mapWithKeys(fn ($label, $key) => ["address.{$key}" => $label])->all(),
            'admission_type' => 'tipo de ingreso',
            'admission_date' => 'fecha de ingreso',
            'bed_id' => 'cama',
            'primary_substance' => 'sustancia principal',
            'therapist_id' => 'terapeuta asignado',
            'physician_id' => 'médico responsable',
            'monthly_fee' => 'cuota de recuperación',
            'planned_discharge_date' => 'salida programada',
            'medical_date' => 'fecha de la valoración médica',
            'medical_time' => 'hora de la valoración médica',
            'toxicology_date' => 'fecha del examen toxicológico',
            'signature' => 'firma',
        ]);

        $family = array_values(array_filter($data['family'] ?? [], fn (array $f) => filled($f['name'] ?? null)));
        if (($data['share_family'] ?? false) && $family === []) {
            throw ValidationException::withMessages(['share_family' => 'Para compartir información, registra al menos un familiar designado.']);
        }

        $planned = $data['planned_discharge_date']
            ?? CarbonImmutable::parse($data['admission_date'])->addMonths(self::DISCHARGE_MONTHS)->toDateString();

        $resident = DB::transaction(function () use ($data, $request, $family, $catalog, $planned) {
            $bed = null;
            if (! empty($data['bed_id'])) {
                $bed = Bed::query()->lockForUpdate()->findOrFail((int) $data['bed_id']);
                if ($bed->occupant()->exists()) {
                    throw ValidationException::withMessages(['bed_id' => 'Esa cama ya está ocupada. Elige otra.']);
                }
            }

            $resident = Resident::create([
                ...array_intersect_key($data, array_flip([
                    'first_name', 'last_name', 'birth_date', 'sex', 'phone', 'email', 'curp', 'admission_type',
                    'admission_date', 'status', 'primary_substance', 'therapist_id', 'physician_id', 'monthly_fee',
                    'admission_reason',
                ])),
                'address_parts' => array_filter($data['address'] ?? []) ?: null,
                'address' => Resident::formatAddress($data['address'] ?? []),
                'folio' => Folio::format('resident', 'R-'),
                'planned_discharge_date' => $planned,
                'program_weeks' => Resident::weeksUntil($data['admission_date'], $planned),
                'bed_id' => $bed?->id,
                'residence_area_id' => $bed?->residence_area_id,
                'created_by' => $request->user()->id,
            ]);

            $folder = "residentes/{$resident->organization_id}/{$resident->id}";
            $signaturePath = $request->hasFile('signature') ? ($request->file('signature')->store($folder, 'local') ?: null) : null;

            foreach ($family as $i => $f) {
                $resident->familyMembers()->create([
                    'name' => $f['name'],
                    'relationship' => $f['relationship'] ?? null,
                    'phone' => $f['phone'] ?? null,
                    'sort_order' => $i,
                ]);
            }

            AdmissionIntake::storePhotos($resident, $request, $folder);
            AdmissionIntake::storeRequirements($resident, $request, $catalog, $folder, (array) ($data['requirements'] ?? []));
            AdmissionIntake::schedule($resident, $data, $request->user());

            $this->createConsents($resident, [...$data, 'family' => $family], $signaturePath, $request->user());

            return $resident;
        });

        $pending = $resident->requirements()->where('status', 'pendiente')->count();

        Audit::log('created', $resident, "registró el ingreso {$resident->folio}", [
            'fotografia' => (bool) $resident->photo_path,
            'firma' => $request->hasFile('signature'),
            'fotos_ingreso' => $resident->photos()->where('kind', 'ingreso')->count(),
            'requisitos_pendientes' => $pending,
        ]);

        $message = "Ingreso registrado con el folio {$resident->folio}.";
        if ($pending > 0) {
            $message .= " Quedan {$pending} requisito(s) pendiente(s) de entregar.";
        }
        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        // Recepción solo captura: no ve el expediente, vuelve al asistente para el siguiente ingreso.
        if (! $request->user()->can(Permission::ResidentsView->value)) {
            return redirect('/residentes/nuevo');
        }

        return redirect("/residentes/{$resident->id}");
    }

    public function show(Request $request, Resident $resident): Response
    {
        Gate::authorize('view', $resident);
        $user = $request->user();

        $canClinical = Gate::allows('viewClinical', $resident);
        $canMedication = Gate::allows('viewMedication', $resident);

        Audit::log('viewed', $resident, "consultó el expediente {$resident->folio}");

        $resident->load(['area:id,name', 'bed:id,label', 'therapist:id,name', 'physician:id,name', 'familyMembers']);

        $sessions = $resident->clinicalSessions()->with('therapist:id,name')
            ->orderByDesc('session_date')->orderByDesc('session_time')->limit(50)->get();

        $attended = $sessions->where('attendance', 'asistio')->count();
        $countable = $sessions->whereIn('attendance', ['asistio', 'falto'])->count();
        $lastMedical = $resident->clinicalSessions()->whereIn('type', ClinicalSession::MEDICAL_TYPES)
            ->where('attendance', 'asistio')->max('session_date');

        $week = $resident->programWeek();

        return Inertia::render('residentes/show', [
            'resident' => [
                'id' => $resident->id,
                'folio' => $resident->folio,
                'full_name' => $resident->fullName(),
                'age' => $resident->birth_date?->age,
                'birth_date' => $resident->birth_date?->toDateString(),
                'sex' => $resident->sex,
                'phone' => $resident->phone,
                'email' => $resident->email,
                'curp' => $resident->curp,
                'has_photo' => (bool) $resident->photo_path,
                'address' => $resident->address,
                'status' => $resident->status,
                'status_label' => Resident::STATUSES[$resident->status] ?? $resident->status,
                'is_active' => $resident->isActive(),
                'admission_date' => $resident->admission_date->toDateString(),
                'admission_type' => Resident::ADMISSION_TYPES[$resident->admission_type ?? ''] ?? null,
                'area' => $resident->area?->name,
                'bed_id' => $resident->bed_id,
                'bed' => $resident->bed?->label,
                'therapist_id' => $resident->therapist_id,
                'therapist' => $resident->therapist?->name,
                'physician_id' => $resident->physician_id,
                'physician' => $resident->physician?->name,
                'monthly_fee' => $resident->monthly_fee,
                'family' => $resident->familyMembers->map(fn (ResidentFamilyMember $f) => $f->toListArray())->values(),
                'program_weeks' => $resident->program_weeks,
                'planned_discharge_date' => $resident->planned_discharge_date?->toDateString(),
                'discharge_date' => $resident->discharge_date?->toDateString(),
                'discharge_reason' => $resident->discharge_reason,
                // Datos clínicos: solo para el personal asignado.
                'primary_substance' => $canClinical ? $resident->primary_substance : null,
                'admission_reason' => $canClinical ? $resident->admission_reason : null,
            ],
            'progress' => [
                'week' => $week,
                'weeks' => $resident->program_weeks,
                'percent' => (int) round($week / max(1, $resident->program_weeks) * 100),
                'attendance' => $countable > 0 ? (int) round($attended / $countable * 100) : null,
                'last_medical' => $lastMedical ? substr((string) $lastMedical, 0, 10) : null,
            ],
            'plan' => $resident->planItems()->with('responsible:id,name')->orderBy('id')->get()
                ->map(fn (TreatmentPlanItem $i) => [
                    'id' => $i->id,
                    'therapy_type' => $i->therapy_type,
                    'therapy_label' => TreatmentPlanItem::TYPES[$i->therapy_type] ?? $i->therapy_type,
                    'responsible_id' => $i->responsible_id,
                    'responsible' => $i->responsible?->name,
                    'frequency' => $i->frequency,
                    'status' => $i->status,
                    'status_label' => TreatmentPlanItem::STATUSES[$i->status] ?? $i->status,
                ]),
            'sessions' => $sessions->map(fn (ClinicalSession $s) => [
                'id' => $s->id,
                'date' => $s->session_date->toDateString(),
                'time' => $s->session_time ? substr($s->session_time, 0, 5) : null,
                'type_label' => $s->typeLabel(),
                'therapist' => $s->therapist?->name,
                'attendance' => $s->attendance,
                'attendance_label' => ClinicalSession::ATTENDANCE[$s->attendance] ?? $s->attendance,
                // Misma regla que ClinicalSessionPolicy::view, sin repetir la consulta de asignación por sesión.
                'can_view_note' => $canClinical || ($user->can(Permission::ClinicalView->value) && in_array($user->id, [$s->recorded_by, $s->therapist_id], true)),
            ]),
            'appointments' => $resident->appointments()->with('therapist:id,name')
                ->where('status', 'pendiente')->where('scheduled_at', '>=', now()->startOfDay())
                ->orderBy('scheduled_at')->limit(5)->get()
                ->map(fn (ResidentAppointment $a) => [
                    'id' => $a->id,
                    'scheduled_at' => $a->scheduled_at->toIso8601String(),
                    'type_label' => ClinicalSession::TYPES[$a->type] ?? $a->type,
                    'therapist' => $a->therapist?->name,
                ]),
            'medication' => $canMedication ? $this->medicationData($resident, Dispensing::allowedFor($user)) : null,
            'medical' => $canClinical ? $this->medicalData($resident) : null,
            'consents' => $resident->consents()->orderBy('id')->get()->map(fn (Consent $c) => [
                'id' => $c->id,
                'type' => $c->type,
                'label' => Consent::TYPES[$c->type] ?? $c->type,
                'granted' => $c->granted,
                'notice_version' => $c->notice_version,
                'granted_at' => $c->granted_at?->toIso8601String(),
                'revoked_at' => $c->revoked_at?->toIso8601String(),
                'detail' => $this->consentDetail($c),
                'partial' => $c->type === 'voluntary_purposes' && $c->granted
                    && in_array(false, (array) ($c->details['purposes'] ?? []), true),
                'has_signature' => (bool) $c->signature_path,
            ]),
            'can' => [
                'manage' => $user->can(Permission::ResidentsManage->value),
                'viewClinical' => $canClinical,
                'writeClinical' => Gate::allows('writeClinical', $resident),
                'viewMedication' => $canMedication,
                'manageMedication' => Gate::allows('manageMedication', $resident) && $resident->isActive(),
                'prescribe' => Gate::allows('prescribe', $resident),
                'dispense' => $canMedication && $resident->isActive() && Dispensing::allowedFor($user),
                'writeMedical' => Gate::allows('writeMedical', $resident),
                'viewSignature' => $user->can(Permission::ResidentsManage->value) || $user->can(Permission::PrivacyView->value),
            ],
            'options' => [
                'planTypes' => $this->options(TreatmentPlanItem::TYPES),
                'planStatuses' => $this->options(TreatmentPlanItem::STATUSES),
                'staff' => $this->staffOptions(),
                'physicians' => $this->staffOptions([Role::Medico]),
                'beds' => $user->can(Permission::ResidentsManage->value)
                    ? Bed::query()->free()->with('area:id,name,sort_order')->get()
                        ->sortBy(fn (Bed $b) => sprintf('%05d-%s-%010s', $b->area->sort_order ?? 0, $b->area?->name, $b->label))
                        ->map(fn (Bed $b) => ['value' => $b->id, 'label' => $b->displayName()])->values()
                    : [],
            ],
            'intake' => [
                'pending_requirements' => $resident->requirements()->where('status', 'pendiente')->count(),
                'pending_charges' => $user->can(Permission::FinanceView->value) || $user->can(Permission::ResidentsManage->value)
                    ? (string) $resident->charges()->where('status', 'pendiente')->sum('amount')
                    : null,
            ],
            'initialTab' => (string) $request->query('tab', 'resumen'),
            'today' => now()->toDateString(),
        ]);
    }

    /** Estatus (valoración / tratamiento), duración del programa, personal asignado y cambio de cama. */
    public function updateAssignment(Request $request, Resident $resident): RedirectResponse
    {
        Gate::authorize(Permission::ResidentsManage->value);
        abort_unless($resident->isActive(), 422, 'El residente ya egresó.');

        $orgId = current_organization()->id;
        $data = $request->validate([
            'status' => ['required', Rule::in(['valoracion', 'tratamiento'])],
            'planned_discharge_date' => ['nullable', 'required_without:program_weeks', 'date', 'after:'.$resident->admission_date->toDateString()],
            'program_weeks' => ['nullable', 'integer', 'min:1', 'max:104'],
            'therapist_id' => ['nullable', 'integer', Rule::in($this->staff()->pluck('id')->all())],
            'physician_id' => ['nullable', 'integer', Rule::in($this->staff([Role::Medico])->pluck('id')->all())],
            'bed_id' => ['nullable', 'integer', Rule::exists('beds', 'id')->where('organization_id', $orgId)->where('active', true)],
            'monthly_fee' => ['nullable', 'numeric', 'min:0', 'max:999999'],
        ], [], [
            'planned_discharge_date' => 'salida programada',
            'program_weeks' => 'duración del programa',
            'therapist_id' => 'terapeuta asignado',
            'physician_id' => 'médico responsable',
            'bed_id' => 'cama',
            'monthly_fee' => 'cuota de recuperación',
        ]);

        $admission = $resident->admission_date->toDateString();
        if (! empty($data['planned_discharge_date'])) {
            $data['program_weeks'] = Resident::weeksUntil($admission, $data['planned_discharge_date']);
        } else {
            $data['planned_discharge_date'] = CarbonImmutable::parse($admission)->addWeeks((int) $data['program_weeks'])->toDateString();
        }

        DB::transaction(function () use ($resident, $data) {
            $bedId = $data['bed_id'] ?? null;
            if ($bedId && $bedId !== $resident->bed_id) {
                $bed = Bed::query()->lockForUpdate()->findOrFail((int) $bedId);
                if ($bed->occupant()->where('residents.id', '!=', $resident->id)->exists()) {
                    throw ValidationException::withMessages(['bed_id' => 'Esa cama ya está ocupada. Elige otra.']);
                }
                $resident->residence_area_id = $bed->residence_area_id;
            }
            $resident->fill([...$data, 'bed_id' => $bedId]);
            $changes = array_keys($resident->getDirty());
            $resident->save();

            Audit::log('updated', $resident, "actualizó la asignación del expediente {$resident->folio}", ['campos' => $changes]);
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Expediente actualizado.']);

        return back();
    }

    /** Egreso o baja: fecha y motivo; libera la cama, cancela citas pendientes y suspende la medicación. */
    public function discharge(Request $request, Resident $resident): RedirectResponse
    {
        Gate::authorize(Permission::ResidentsManage->value);

        if (! $resident->isActive()) {
            throw ValidationException::withMessages(['status' => 'El residente ya tiene registrado su egreso.']);
        }

        $data = $request->validate([
            'status' => ['required', Rule::in(['egresado', 'baja'])],
            'discharge_date' => ['required', 'date', 'after_or_equal:'.$resident->admission_date->toDateString(), 'before_or_equal:today'],
            'discharge_reason' => ['required', 'string', 'max:2000'],
        ], [], [
            'discharge_date' => 'fecha de egreso',
            'discharge_reason' => 'motivo',
        ]);

        DB::transaction(function () use ($resident, $data) {
            $resident->update([...$data, 'bed_id' => null]);

            $resident->appointments()->where('status', 'pendiente')->update(['status' => 'cancelada']);
            $resident->toxicologyTests()->where('status', 'pendiente')->update(['status' => 'cancelado']);
            $resident->outings()->where('status', 'pendiente')->update(['status' => 'cancelado']);
            $resident->prescriptions()->where('active', true)->each(function (Prescription $p) use ($data) {
                $p->update(['active' => false, 'end_date' => $p->end_date ?? $data['discharge_date']]);
            });
        });

        $label = $data['status'] === 'baja' ? 'la baja' : 'el egreso';
        Audit::log('discharged', $resident, "registró {$label} del expediente {$resident->folio}");

        Inertia::flash('toast', ['type' => 'success', 'message' => "Se registró {$label} de {$resident->folio}. La cama quedó libre."]);

        return back();
    }

    /** Ficha del residente en PDF (datos generales, sin notas clínicas). */
    public function sheet(Resident $resident): \Illuminate\Http\Response
    {
        Gate::authorize('view', $resident);

        $resident->load(['area:id,name', 'bed:id,label', 'therapist:id,name', 'physician:id,name', 'planItems.responsible:id,name', 'consents', 'familyMembers']);
        $org = current_organization();

        $logo = null;
        if ($org->logo_path && Storage::disk('public')->exists($org->logo_path)) {
            $path = Storage::disk('public')->path($org->logo_path);
            $mime = mime_content_type($path) ?: 'image/png';
            $logo = 'data:'.$mime.';base64,'.base64_encode((string) file_get_contents($path));
        }

        $photo = null;
        if ($resident->photo_path && Storage::disk('local')->exists($resident->photo_path)) {
            $mime = Storage::disk('local')->mimeType($resident->photo_path) ?: 'image/jpeg';
            $photo = 'data:'.$mime.';base64,'.base64_encode((string) Storage::disk('local')->get($resident->photo_path));
        }

        Audit::log('exported', $resident, "imprimió la ficha del expediente {$resident->folio}");

        return Pdf::loadView('pdf.residente-ficha', [
            'org' => $org,
            'logo' => $logo,
            'photo' => $photo,
            'resident' => $resident,
            'week' => $resident->programWeek(),
            'consents' => $resident->consents->map(fn (Consent $c) => [
                'label' => Consent::TYPES[$c->type] ?? $c->type,
                'granted' => $c->granted && ! $c->revoked_at,
                'detail' => $this->consentDetail($c),
            ]),
            'generatedAt' => now(),
            'generatedBy' => request()->user()->name,
        ])->stream("ficha-{$resident->folio}.pdf");
    }

    /** Fotografía del residente (disco privado); la consulta queda cubierta por la del expediente. */
    public function photo(Resident $resident): StreamedResponse
    {
        Gate::authorize('view', $resident);
        abort_unless($resident->photo_path && Storage::disk('local')->exists($resident->photo_path), 404);

        return Storage::disk('local')->response($resident->photo_path, null, ['Cache-Control' => 'private, max-age=300']);
    }

    /** Firma de un consentimiento, dibujada o escaneada (disco privado). */
    public function signature(Request $request, Resident $resident, Consent $consent): StreamedResponse
    {
        abort_unless($request->user()->can(Permission::ResidentsManage->value) || $request->user()->can(Permission::PrivacyView->value), 403);
        abort_unless($consent->resident_id === $resident->id && $consent->signature_path, 404);
        abort_unless(Storage::disk('local')->exists($consent->signature_path), 404);

        Audit::log('viewed', $resident, "consultó la firma de consentimiento del expediente {$resident->folio}");

        return Storage::disk('local')->response($consent->signature_path);
    }

    // ---------------------------------------------------------------------

    private function programSummary(Resident $r): ?string
    {
        $labels = $r->planItems->pluck('therapy_type')->unique()
            ->map(fn (string $t) => TreatmentPlanItem::TYPES[$t] ?? $t)->values();

        return $labels->isEmpty() ? null : $labels->implode(', ');
    }

    /** @return array<string, mixed> */
    private function medicationData(Resident $resident, bool $withInventory): array
    {
        $prescriptions = $resident->prescriptions()->with(['prescriber:id,name', 'inventoryItem:id,name,unit'])
            ->orderByDesc('active')->orderByDesc('start_date')->get();
        $dispensed = $withInventory ? Dispensing::totals($prescriptions->pluck('id')->all()) : [];

        return [
            'today' => MedicationAdministration::slotsFor(now(), $resident->id),
            'inventory' => $withInventory ? Dispensing::itemOptions() : null,
            'prescriptions' => $prescriptions
                ->map(fn (Prescription $p) => [
                    'id' => $p->id,
                    'medication' => $p->medication,
                    'dose' => $p->dose,
                    'schedule' => $p->schedule,
                    'start_date' => $p->start_date->toDateString(),
                    'end_date' => $p->end_date?->toDateString(),
                    'instructions' => $p->instructions,
                    'active' => $p->active,
                    'prescriber' => $p->prescriber?->name,
                    'inventory_item_id' => $p->inventory_item_id,
                    'dispensed' => $withInventory && $p->inventoryItem ? [
                        'item' => $p->inventoryItem->name,
                        'unit' => $p->inventoryItem->unit,
                        'quantity' => $dispensed[$p->id]['quantity'] ?? 0.0,
                        'last' => $dispensed[$p->id]['last'] ?? null,
                    ] : null,
                ]),
        ];
    }

    /**
     * Historia médica y consultas o valoraciones médicas (solo personal clínico asignado).
     *
     * @return array<string, mixed>
     */
    private function medicalData(Resident $resident): array
    {
        $history = $resident->medicalHistory()->with('editor:id,name')->first();

        $assessments = $resident->medicalAssessments()
            ->with(['session' => fn ($q) => $q->with('therapist:id,name')])
            ->get()
            ->sortByDesc(fn (MedicalAssessment $a) => $a->session?->session_date?->toDateString().' '.$a->session?->session_time)
            ->take(20)
            ->values();

        return [
            'history' => $history ? [
                'blood_type' => $history->blood_type,
                ...collect(MedicalHistory::TEXT_FIELDS)->mapWithKeys(fn ($label, $key) => [$key => $history->{$key}])->all(),
                'updated_by' => $history->editor?->name,
                'updated_at' => $history->updated_at?->toIso8601String(),
            ] : null,
            'fields' => $this->options(MedicalHistory::TEXT_FIELDS),
            'bloodTypes' => MedicalHistory::BLOOD_TYPES,
            'assessments' => $assessments->map(fn (MedicalAssessment $a) => [
                'id' => $a->id,
                'session_id' => $a->clinical_session_id,
                'date' => $a->session?->session_date?->toDateString(),
                'type_label' => $a->session?->typeLabel(),
                'physician' => $a->session?->therapist?->name,
                'vitals' => $a->vitals(),
                'diagnosis' => $a->diagnosis,
                'withdrawal_risk' => $a->withdrawal_risk,
                'withdrawal_label' => $a->withdrawal_risk ? (MedicalAssessment::WITHDRAWAL_RISK[$a->withdrawal_risk] ?? null) : null,
            ]),
        ];
    }

    private function consentDetail(Consent $c): ?string
    {
        $details = $c->details ?? [];

        return match ($c->type) {
            'privacy_notice' => 'Versión '.($c->notice_version ?? '—').($c->granted_at ? ' · firmado el '.$c->granted_at->translatedFormat('j M Y') : ''),
            'sensitive_data' => 'Consentimiento expreso y por escrito'.($c->signature_path ? ', con firma autógrafa' : ''),
            'voluntary_purposes' => $this->purposesDetail((array) ($details['purposes'] ?? [])),
            'share_family' => isset($details['family'])
                ? (collect((array) $details['family'])->map(fn ($f) => trim(($f['relationship'] ?? '').' '.($f['name'] ?? '')))->filter()->implode(', ') ?: null)
                : (trim(($details['relationship'] ?? '').' '.($details['family_name'] ?? '')) ?: null),
            default => null,
        };
    }

    /** @param array<string, bool> $purposes */
    private function purposesDetail(array $purposes): ?string
    {
        $accepted = collect($purposes)->filter()->keys()->map(fn ($k) => self::VOLUNTARY_PURPOSES[$k] ?? $k);
        $rejected = collect($purposes)->reject()->keys()->map(fn ($k) => self::VOLUNTARY_PURPOSES[$k] ?? $k);

        $parts = [];
        if ($accepted->isNotEmpty()) {
            $parts[] = 'Aceptadas: '.$accepted->implode(', ');
        }
        if ($rejected->isNotEmpty()) {
            $parts[] = 'rechazadas: '.mb_strtolower($rejected->implode(', '));
        }

        return $parts ? implode('; ', $parts) : null;
    }

    /** @param array<string, mixed> $data */
    private function createConsents(Resident $resident, array $data, ?string $signaturePath, User $user): void
    {
        $now = now();
        $base = ['resident_id' => $resident->id, 'recorded_by' => $user->id];

        Consent::create([...$base, 'type' => 'privacy_notice', 'granted' => true, 'granted_at' => $now,
            'notice_version' => $this->noticeVersion(), 'signature_path' => $signaturePath]);

        Consent::create([...$base, 'type' => 'sensitive_data', 'granted' => true, 'granted_at' => $now,
            'notice_version' => $this->noticeVersion(), 'signature_path' => $signaturePath]);

        $purposes = collect(self::VOLUNTARY_PURPOSES)
            ->mapWithKeys(fn ($label, $key) => [$key => (bool) ($data['purposes'][$key] ?? false)])->all();
        $anyPurpose = in_array(true, $purposes, true);

        Consent::create([...$base, 'type' => 'voluntary_purposes', 'granted' => $anyPurpose,
            'granted_at' => $anyPurpose ? $now : null, 'notice_version' => $this->noticeVersion(),
            'details' => ['purposes' => $purposes], 'signature_path' => $signaturePath]);

        $share = (bool) ($data['share_family'] ?? false);
        Consent::create([...$base, 'type' => 'share_family', 'granted' => $share,
            'granted_at' => $share ? $now : null, 'notice_version' => $this->noticeVersion(),
            'details' => $share ? [
                'family_name' => $data['family'][0]['name'] ?? null,
                'relationship' => $data['family'][0]['relationship'] ?? null,
                'family' => array_map(fn (array $f) => [
                    'name' => $f['name'], 'relationship' => $f['relationship'] ?? null,
                ], $data['family'] ?? []),
            ] : null, 'signature_path' => $signaturePath]);
    }

    /** Versión vigente del aviso de privacidad (módulo Privacidad) o la versión inicial. */
    private function noticeVersion(): string
    {
        if ($this->noticeVersion === null) {
            $current = PrivacyNotice::current();
            $this->noticeVersion = (string) ($current?->version ?: self::DEFAULT_NOTICE_VERSION);
        }

        return $this->noticeVersion;
    }
}
