<?php

namespace App\Http\Controllers\Personal;

use App\Enums\Permission;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\Agreement;
use App\Models\Membership;
use App\Models\StaffEvent;
use App\Models\StaffMember;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** Personal y voluntariado: listados, alta y detalle de colaboradores y voluntarios. */
class StaffController extends Controller
{
    public const TABS = ['colaboradores', 'voluntarios', 'eventos', 'convenios'];

    public function index(Request $request): Response
    {
        Gate::authorize(Permission::StaffView->value);

        $tab = in_array($request->query('pestana'), self::TABS, true) ? $request->query('pestana') : 'colaboradores';

        $list = fn (string $type) => StaffMember::query()
            ->where('type', $type)
            ->orderByRaw("CASE status WHEN 'baja_pendiente' THEN 0 WHEN 'activo' THEN 1 ELSE 2 END")
            ->orderBy('name')
            ->get()
            ->map(fn (StaffMember $m) => $m->toListArray())
            ->values();

        return Inertia::render('personal/index', [
            'tab' => $tab,
            'counts' => [
                'colaboradores' => StaffMember::collaborators()->where('status', '!=', 'baja')->count(),
                'voluntarios' => StaffMember::volunteers()->where('status', '!=', 'baja')->count(),
                'eventos' => StaffEvent::upcoming()->count(),
                'convenios' => Agreement::count(),
            ],
            'collaborators' => $tab === 'colaboradores' ? $list('colaborador') : [],
            'volunteers' => $tab === 'voluntarios' ? $list('voluntario') : [],
            'upcomingEvents' => $tab === 'eventos'
                ? StaffEvent::upcoming()->get()->map(fn (StaffEvent $e) => $e->toListArray())->values()
                : [],
            'pastEvents' => $tab === 'eventos'
                ? StaffEvent::query()->whereDate('date', '<', today())->orderByDesc('date')->limit(10)->get()
                    ->map(fn (StaffEvent $e) => $e->toListArray())->values()
                : [],
            'agreements' => $tab === 'convenios'
                ? Agreement::query()->orderBy('expires_on')->get()->map(fn (Agreement $a) => $a->toListArray())->values()
                : [],
            'comiteActive' => current_organization()->hasModule('comite'),
        ]);
    }

    public function create(Request $request): Response
    {
        Gate::authorize(Permission::StaffManage->value);

        return Inertia::render('personal/create', [
            'type' => $request->query('tipo') === 'voluntario' ? 'voluntario' : 'colaborador',
            'areas' => self::options(StaffMember::AREAS),
            'contractTypes' => self::options(StaffMember::CONTRACT_TYPES),
            'activities' => self::options(StaffMember::ACTIVITIES),
            'roles' => array_map(fn (Role $r) => [
                'value' => $r->value,
                'label' => self::roleOptionLabel($r),
            ], $this->grantableRoles($request->user())),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize(Permission::StaffManage->value);

        $isVolunteer = $request->input('type') === 'voluntario';
        $grantable = array_map(fn (Role $r) => $r->value, $this->grantableRoles($request->user()));

        $data = $request->validate([
            'type' => ['required', Rule::in(array_keys(StaffMember::TYPES))],
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255', Rule::requiredIf(! $isVolunteer && $request->filled('system_role'))],
            'start_date' => ['nullable', 'date'],
            // Colaborador
            'position' => [Rule::requiredIf(! $isVolunteer), 'nullable', 'string', 'max:255'],
            'area' => [Rule::requiredIf(! $isVolunteer), 'nullable', Rule::in(array_keys(StaffMember::AREAS))],
            'contract_type' => ['nullable', Rule::in(array_keys(StaffMember::CONTRACT_TYPES))],
            'system_role' => ['nullable', Rule::in($grantable)],
            // Voluntario
            'activity' => [Rule::requiredIf($isVolunteer), 'nullable', Rule::in(array_keys(StaffMember::ACTIVITIES))],
            'monthly_hours' => ['nullable', 'integer', 'min:0', 'max:744'],
            'availability' => ['nullable', 'string', 'max:255'],
            'confidentiality' => [Rule::requiredIf($isVolunteer), 'boolean', $isVolunteer ? 'accepted' : 'nullable'],
        ], [
            'email.required' => 'El correo es obligatorio para dar acceso al sistema.',
            'confidentiality.required' => 'Confirma que se explicó el compromiso de confidencialidad.',
            'confidentiality.accepted' => 'Confirma que se explicó el compromiso de confidencialidad.',
        ], [
            'name' => 'nombre completo',
            'phone' => 'teléfono',
            'email' => 'correo',
            'start_date' => 'fecha',
            'position' => 'puesto',
            'area' => 'área',
            'contract_type' => 'tipo de contratación',
            'system_role' => 'acceso al sistema',
            'activity' => 'actividad',
            'monthly_hours' => 'horas comprometidas al mes',
            'availability' => 'disponibilidad',
        ]);

        $email = isset($data['email']) ? Str::lower(trim($data['email'])) : null;
        $role = (! $isVolunteer && ! empty($data['system_role'])) ? Role::from($data['system_role']) : null;

        $attributes = [
            'type' => $data['type'],
            'name' => $data['name'],
            'phone' => $data['phone'] ?? null,
            'email' => $email,
            'start_date' => $data['start_date'] ?? null,
            'status' => 'activo',
        ];

        if ($isVolunteer) {
            $attributes += [
                'activity' => $data['activity'],
                'monthly_hours' => $data['monthly_hours'] ?? null,
                'availability' => $data['availability'] ?? null,
                'confidentiality_accepted_at' => now(),
            ];
        } else {
            $attributes += [
                'position' => $data['position'],
                'area' => $data['area'],
                'contract_type' => $data['contract_type'] ?? null,
                'system_role' => $role?->value,
            ];
        }

        $sendLinkTo = null;

        $member = DB::transaction(function () use ($attributes, $role, $email, $request, &$sendLinkTo) {
            $user = null;

            if ($role !== null && $email !== null) {
                [$user, $sendLink] = $this->grantAccess($request->user(), $attributes['name'], $email, $role);
                $sendLinkTo = $sendLink ? $user : null;
            }

            return StaffMember::create($attributes + ['user_id' => $user?->id]);
        });

        if ($sendLinkTo !== null) {
            Password::broker()->sendResetLink(['email' => $sendLinkTo->email]);
        }

        $label = $isVolunteer ? 'voluntario' : 'colaborador';
        Audit::log('created', $member, "registró el alta de {$label} {$member->name}", array_filter([
            'acceso' => $role?->value,
        ]));

        if ($role !== null) {
            Audit::log('updated', $member->user, "dio acceso al sistema a {$member->name} como {$role->label()}");
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => $isVolunteer
            ? 'Alta registrada. Quedó en el padrón de voluntarios.'
            : ($sendLinkTo !== null
                ? 'Alta registrada. Se envió un correo para definir la contraseña de acceso.'
                : 'Alta registrada.'),
        ]);

        return to_route('personal.show', $member->id);
    }

    public function show(Request $request, int $staffMember): Response
    {
        Gate::authorize(Permission::StaffView->value);

        $member = StaffMember::with(['user', 'exitRequester', 'exitDecider'])->findOrFail($staffMember);
        $org = current_organization();

        $membership = $member->user_id
            ? Membership::query()->where('organization_id', $org->id)->where('user_id', $member->user_id)->first()
            : null;

        return Inertia::render('personal/show', [
            'member' => [
                ...$member->toListArray(),
                'phone' => $member->phone,
                'email' => $member->email,
                'contract_type' => $member->contract_type ? StaffMember::CONTRACT_TYPES[$member->contract_type] ?? null : null,
                'availability' => $member->availability,
                'start_date' => $member->start_date?->toDateString(),
                'confidentiality_accepted_at' => $member->confidentiality_accepted_at?->toIso8601String(),
                'exit_reason' => $member->exit_reason,
                'exit_date' => $member->exit_date?->toDateString(),
                'exit_requested_by' => $member->exitRequester?->name,
                'exit_requested_at' => $member->exit_requested_at?->toIso8601String(),
                'exit_decided_by' => $member->exitDecider?->name,
                'exit_decided_at' => $member->exit_decided_at?->toIso8601String(),
                'account' => $membership ? [
                    'email' => $member->user?->email,
                    'role_label' => $membership->role->label(),
                    'active' => $membership->active,
                ] : null,
            ],
            'comiteActive' => $org->hasModule('comite'),
            'isExitRequester' => $member->exit_requested_by !== null && $member->exit_requested_by === $request->user()->id,
        ]);
    }

    /**
     * Crea o reutiliza la cuenta por correo y la agrega al centro con el rol.
     *
     * @return array{0: User, 1: bool} [usuario, enviar enlace para definir contraseña]
     */
    private function grantAccess(User $actor, string $name, string $email, Role $role): array
    {
        $org = current_organization();
        $user = User::query()->whereRaw('lower(email) = ?', [$email])->first();
        $isNew = $user === null;

        if ($isNew) {
            $user = User::create(['name' => $name, 'email' => $email, 'password' => Str::random(40)]);
        }

        if ($user->id === $actor->id) {
            throw ValidationException::withMessages(['email' => 'No puedes cambiar tu propio acceso desde un alta.']);
        }

        if (StaffMember::query()->where('user_id', $user->id)->exists()) {
            throw ValidationException::withMessages(['email' => 'Esta cuenta ya está registrada en el personal del centro.']);
        }

        $existing = Membership::query()->where('organization_id', $org->id)->where('user_id', $user->id)->first();
        $grantable = $this->grantableRoles($actor);

        if ($existing && ! in_array($existing->role, $grantable, true)) {
            throw ValidationException::withMessages(['email' => 'Esta cuenta tiene un rol que solo Administración puede cambiar.']);
        }

        if ($user->email_verified_at === null) {
            $user->forceFill(['email_verified_at' => now()])->save();
        }

        $org->addMember($user, $role);

        return [$user, $existing === null];
    }

    /** @return list<Role> */
    private function grantableRoles(User $user): array
    {
        $roles = [Role::Terapeuta, Role::Medico, Role::Administrativo];

        if ($user->can(Permission::UsersManage->value)) {
            $roles = [...$roles, Role::Consejo, Role::Comite, Role::Admin];
        }

        return $roles;
    }

    private static function roleOptionLabel(Role $role): string
    {
        return match ($role) {
            Role::Terapeuta => 'Terapeuta (expedientes asignados)',
            Role::Medico => 'Médico (expedientes y medicación)',
            Role::Administrativo => 'Administrativo (altas y cobros)',
            Role::Consejo => 'Consejo Directivo',
            Role::Comite => 'Comité de Vigilancia',
            Role::Admin => 'Administración (configura todo)',
            default => $role->label(),
        };
    }

    /**
     * @param  array<string, string>  $map
     * @return list<array{value: string, label: string}>
     */
    private static function options(array $map): array
    {
        return array_map(fn ($v, $l) => ['value' => $v, 'label' => $l], array_keys($map), $map);
    }
}
