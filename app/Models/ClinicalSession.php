<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Sesión clínica registrada (terapia o valoración médica). La nota y los acuerdos van cifrados
 * y solo los ve el personal asignado (ver ResidentPolicy / ClinicalSessionPolicy).
 *
 * @property int $id
 * @property int $resident_id
 * @property string $type
 * @property int|null $therapist_id
 * @property int|null $recorded_by
 * @property CarbonImmutable $session_date
 * @property string|null $session_time
 * @property int|null $duration_minutes
 * @property string $attendance
 * @property string|null $evolution
 * @property string $note
 * @property string|null $agreements
 * @property CarbonImmutable|null $next_session_date
 * @property string|null $next_session_time
 */
class ClinicalSession extends Model
{
    use BelongsToOrganization, HasFactory;

    public const TYPES = [
        'individual' => 'Terapia individual',
        'familiar' => 'Terapia familiar',
        'grupal' => 'Terapia grupal',
        'valoracion_medica' => 'Valoración médica',
    ];

    public const ATTENDANCE = [
        'asistio' => 'Asistió',
        'falto' => 'Faltó',
        'reprogramada' => 'Reprogramada',
    ];

    public const EVOLUTION = [
        'favorable' => 'Favorable',
        'estable' => 'Estable',
        'requiere_atencion' => 'Requiere atención',
    ];

    protected $guarded = ['id', 'organization_id'];

    protected function casts(): array
    {
        return [
            'session_date' => 'date',
            'next_session_date' => 'date',
            'note' => 'encrypted',
            'agreements' => 'encrypted',
            'notify_director' => 'boolean',
            'duration_minutes' => 'integer',
        ];
    }

    /** @return BelongsTo<Resident, $this> */
    public function resident(): BelongsTo
    {
        return $this->belongsTo(Resident::class);
    }

    /** @return BelongsTo<User, $this> */
    public function therapist(): BelongsTo
    {
        return $this->belongsTo(User::class, 'therapist_id');
    }

    /** @return BelongsTo<User, $this> */
    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }
}
