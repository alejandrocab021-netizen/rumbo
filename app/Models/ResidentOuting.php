<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Asunto externo de un residente (audiencia, cita médica fuera, trámite...). El sistema avisa
 * 1 o 2 días antes (notice_days) y el mismo día.
 *
 * @property int $id
 * @property int $resident_id
 * @property string $type
 * @property CarbonImmutable $scheduled_at
 * @property string|null $place
 * @property string|null $description
 * @property string|null $companion
 * @property CarbonImmutable|null $expected_return_at
 * @property int $notice_days
 * @property string $status
 * @property CarbonImmutable|null $departed_at
 * @property CarbonImmutable|null $returned_at
 * @property int|null $created_by
 */
class ResidentOuting extends Model
{
    use BelongsToOrganization;

    public const TYPES = [
        'juzgado' => 'Audiencia o juzgado',
        'medica' => 'Cita médica externa',
        'tramite' => 'Trámite',
        'familiar' => 'Asunto familiar',
        'otro' => 'Otro',
    ];

    public const STATUSES = [
        'pendiente' => 'Programado',
        'fuera' => 'Fuera del centro',
        'realizado' => 'Regresó',
        'cancelado' => 'Cancelado',
    ];

    protected $guarded = ['id', 'organization_id'];

    protected function casts(): array
    {
        return [
            'scheduled_at' => 'immutable_datetime',
            'expected_return_at' => 'immutable_datetime',
            'departed_at' => 'immutable_datetime',
            'returned_at' => 'immutable_datetime',
            'description' => 'encrypted',
            'notice_days' => 'integer',
        ];
    }

    /** @return BelongsTo<Resident, $this> */
    public function resident(): BelongsTo
    {
        return $this->belongsTo(Resident::class);
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }
}
