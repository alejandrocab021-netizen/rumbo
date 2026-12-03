<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Colaborador o voluntario del centro (módulo Personal).
 *
 * @property int $id
 * @property int|null $user_id
 * @property string $type
 * @property string $name
 * @property string|null $email
 * @property string|null $position
 * @property string|null $area
 * @property string|null $activity
 * @property int|null $monthly_hours
 * @property string $status
 * @property Carbon|null $start_date
 * @property Carbon|null $exit_date
 * @property int|null $exit_requested_by
 * @property CarbonImmutable|null $exit_requested_at
 * @property CarbonImmutable|null $exit_decided_at
 * @property CarbonImmutable|null $confidentiality_accepted_at
 */
class StaffMember extends Model
{
    use BelongsToOrganization;

    public const TYPES = [
        'colaborador' => 'Colaborador',
        'voluntario' => 'Voluntario',
    ];

    public const AREAS = [
        'clinica' => 'Clínica',
        'administrativa' => 'Administrativa',
        'servicios' => 'Servicios',
    ];

    public const CONTRACT_TYPES = [
        'tiempo_completo' => 'Tiempo completo',
        'medio_tiempo' => 'Medio tiempo',
        'honorarios' => 'Por honorarios',
    ];

    public const ACTIVITIES = [
        'platicas' => 'Pláticas de apoyo',
        'talleres' => 'Talleres de oficios',
        'acompanamiento' => 'Acompañamiento',
        'cocina' => 'Cocina comunitaria',
        'mantenimiento' => 'Mantenimiento',
    ];

    public const STATUSES = [
        'activo' => 'Activo',
        'baja_pendiente' => 'Baja pendiente',
        'baja' => 'Baja',
    ];

    protected $guarded = ['id', 'organization_id'];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'exit_date' => 'date',
            'exit_requested_at' => 'datetime',
            'exit_decided_at' => 'datetime',
            'confidentiality_accepted_at' => 'datetime',
            'monthly_hours' => 'integer',
            'user_id' => 'integer',
            'exit_requested_by' => 'integer',
            'exit_decided_by' => 'integer',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<User, $this> */
    public function exitRequester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'exit_requested_by');
    }

    /** @return BelongsTo<User, $this> */
    public function exitDecider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'exit_decided_by');
    }

    /** @param Builder<self> $query */
    public function scopeCollaborators(Builder $query): void
    {
        $query->where('type', 'colaborador');
    }

    /** @param Builder<self> $query */
    public function scopeVolunteers(Builder $query): void
    {
        $query->where('type', 'voluntario');
    }

    public function isVolunteer(): bool
    {
        return $this->type === 'voluntario';
    }

    public function isActive(): bool
    {
        return $this->status === 'activo';
    }

    public function isExitPending(): bool
    {
        return $this->status === 'baja_pendiente';
    }

    /** Voluntario que empezó hace menos de 30 días. */
    public function isNew(): bool
    {
        return $this->isVolunteer() && $this->isActive()
            && $this->start_date !== null && $this->start_date->greaterThan(today()->subDays(30));
    }

    public function statusLabel(): string
    {
        if ($this->isNew()) {
            return 'Nuevo';
        }

        return self::STATUSES[$this->status] ?? $this->status;
    }

    public function areaLabel(): ?string
    {
        return $this->area ? (self::AREAS[$this->area] ?? $this->area) : null;
    }

    public function activityLabel(): ?string
    {
        return $this->activity ? (self::ACTIVITIES[$this->activity] ?? $this->activity) : null;
    }

    /** @return array<string, mixed> */
    public function toListArray(): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type,
            'name' => $this->name,
            'position' => $this->position,
            'area' => $this->areaLabel(),
            'activity' => $this->activityLabel(),
            'monthly_hours' => $this->monthly_hours,
            'status' => $this->status,
            'status_label' => $this->statusLabel(),
            'is_new' => $this->isNew(),
            'has_access' => $this->user_id !== null,
        ];
    }
}
