<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Examen toxicológico programado. Se programa al ingreso y solo se repite si el médico lo solicita.
 * El resultado (sustancias y notas) se guarda cifrado.
 *
 * @property int $id
 * @property int $resident_id
 * @property CarbonImmutable $scheduled_date
 * @property string $status
 * @property int|null $requested_by
 * @property string|null $result
 * @property list<string>|null $substances
 * @property string|null $notes
 * @property string|null $photo_path
 * @property CarbonImmutable|null $performed_at
 * @property int|null $recorded_by
 */
class ToxicologyTest extends Model
{
    use BelongsToOrganization;

    public const STATUSES = [
        'pendiente' => 'Pendiente',
        'realizado' => 'Realizado',
        'cancelado' => 'Cancelado',
    ];

    public const RESULTS = [
        'negativo' => 'Negativo',
        'positivo' => 'Positivo',
    ];

    protected $guarded = ['id', 'organization_id'];

    protected function casts(): array
    {
        return [
            'scheduled_date' => 'immutable_date',
            'performed_at' => 'immutable_date',
            'substances' => 'encrypted:array',
            'notes' => 'encrypted',
        ];
    }

    /** @return BelongsTo<Resident, $this> */
    public function resident(): BelongsTo
    {
        return $this->belongsTo(Resident::class);
    }

    /** @return BelongsTo<User, $this> */
    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    /** @return BelongsTo<User, $this> */
    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
