<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use App\Privacy\ArcoDeadline;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Date;

/**
 * Solicitud de derechos ARCO (acceso, rectificación, cancelación, oposición)
 * o de revocación del consentimiento. Folio A-001 por centro.
 *
 * @property int $id
 * @property string $folio
 * @property string $right
 * @property string $holder_type
 * @property int|null $resident_id
 * @property string|null $holder_name
 * @property string $channel
 * @property CarbonImmutable $received_on
 * @property CarbonImmutable $due_on
 * @property string $status
 * @property string|null $response
 * @property CarbonImmutable|null $responded_on
 * @property string|null $revoked_consent_type
 * @property CarbonImmutable|null $consent_revoked_at
 */
class ArcoRequest extends Model
{
    use BelongsToOrganization;

    public const RIGHTS = [
        'access' => 'Acceso a sus datos',
        'rectification' => 'Rectificación',
        'cancellation' => 'Cancelación',
        'opposition' => 'Oposición al tratamiento',
        'revocation' => 'Revocación del consentimiento',
    ];

    public const HOLDER_TYPES = [
        'resident' => 'Residente',
        'collaborator' => 'Colaborador',
        'volunteer' => 'Voluntario',
        'donor' => 'Donante',
        'other' => 'Otro',
    ];

    public const CHANNELS = [
        'in_person' => 'Escrito entregado en el centro',
        'privacy_email' => 'Correo electrónico de privacidad',
        'legal_representative' => 'Representante legal',
    ];

    public const STATUSES = [
        'received' => 'Recibida',
        'in_process' => 'En proceso',
        'attended' => 'Atendida',
        'rejected' => 'Improcedente',
    ];

    public const OPEN_STATUSES = ['received', 'in_process'];

    protected $guarded = ['id', 'organization_id'];

    protected function casts(): array
    {
        return [
            'received_on' => 'date',
            'due_on' => 'date',
            'responded_on' => 'date',
            'consent_revoked_at' => 'datetime',
            'identity_verified' => 'boolean',
            'description' => 'encrypted',
            'response' => 'encrypted',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $request) {
            if ($request->isDirty('received_on')) {
                $request->due_on = ArcoDeadline::for($request->received_on);
            }
        });
    }

    /** @param Builder<self> $query */
    public function scopeOpen(Builder $query): void
    {
        $query->whereIn('status', self::OPEN_STATUSES);
    }

    /**
     * Abiertas que vencen en los próximos $days días naturales (o ya vencidas).
     *
     * @param  Builder<self>  $query
     */
    public function scopeDueSoon(Builder $query, int $days = 3): void
    {
        $query->whereIn('status', self::OPEN_STATUSES)->whereDate('due_on', '<=', self::today()->addDays($days)->toDateString());
    }

    public static function today(): CarbonImmutable
    {
        return Date::today();
    }

    public function isOpen(): bool
    {
        return in_array($this->status, self::OPEN_STATUSES, true);
    }

    /** Días naturales que faltan para la fecha límite (negativo si venció). */
    public function daysLeft(): int
    {
        return (int) self::today()->diffInDays($this->due_on, false);
    }

    public function holderLabel(): string
    {
        if ($this->holder_type === 'resident' && $this->resident) {
            return $this->resident->folio.' · '.$this->resident->shortName();
        }

        return (string) $this->holder_name;
    }

    /** "Vence hoy", "Vence en 2 días", "Venció hace 1 día". */
    public function dueLabel(): string
    {
        $d = $this->daysLeft();

        return match (true) {
            $d === 0 => 'vence hoy',
            $d === 1 => 'vence mañana',
            $d > 1 => "vence en {$d} días",
            $d === -1 => 'venció ayer',
            default => 'venció hace '.abs($d).' días',
        };
    }

    /** @return BelongsTo<Resident, $this> */
    public function resident(): BelongsTo
    {
        return $this->belongsTo(Resident::class);
    }

    /** @return BelongsTo<User, $this> */
    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
