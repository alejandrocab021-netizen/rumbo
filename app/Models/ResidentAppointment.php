<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Cita de la agenda de un residente. Se crea con la "próxima sesión" al registrar una sesión
 * y se marca realizada (o faltó / reprogramada) cuando se registra la sesión de ese día.
 *
 * @property int $id
 * @property int $resident_id
 * @property string $type
 * @property int|null $therapist_id
 * @property CarbonImmutable $scheduled_at
 * @property string $status
 */
class ResidentAppointment extends Model
{
    use BelongsToOrganization, HasFactory;

    public const STATUSES = [
        'pendiente' => 'Pendiente',
        'realizada' => 'Realizada',
        'falto' => 'Faltó',
        'reprogramada' => 'Reprogramada',
        'cancelada' => 'Cancelada',
    ];

    protected $guarded = ['id', 'organization_id'];

    protected function casts(): array
    {
        return ['scheduled_at' => 'datetime'];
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

    public static function statusForAttendance(string $attendance): string
    {
        return match ($attendance) {
            'asistio' => 'realizada',
            'falto' => 'falto',
            default => 'reprogramada',
        };
    }
}
