<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Registro de una toma programada (prescripción + fecha + horario).
 *
 * @property int $id
 * @property int $prescription_id
 * @property int $resident_id
 * @property CarbonImmutable $date
 * @property string $scheduled_time
 * @property string $status
 * @property int|null $administered_by
 * @property CarbonImmutable|null $administered_at
 */
class MedicationAdministration extends Model
{
    use BelongsToOrganization, HasFactory;

    public const STATUSES = [
        'administrado' => 'Administrado',
        'pendiente' => 'Pendiente',
        'omitido' => 'Omitido',
    ];

    protected $guarded = ['id', 'organization_id'];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'administered_at' => 'datetime',
        ];
    }

    /**
     * Tomas programadas de un día (todas las prescripciones vigentes x horario), con su registro
     * si ya existe; sin registro cuentan como pendientes.
     *
     * @return list<array{prescription_id: int, resident_id: int, medication: string, dose: string, time: string, status: string, status_label: string, administered_by: string|null, administered_at: string|null, notes: string|null}>
     */
    public static function slotsFor(CarbonInterface $date, ?int $residentId = null): array
    {
        $prescriptions = Prescription::query()
            ->activeOn($date)
            ->when($residentId, fn ($q) => $q->where('resident_id', $residentId))
            ->whereHas('resident', fn ($q) => $q->whereIn('status', ['valoracion', 'tratamiento']))
            ->with(['administrations' => fn ($q) => $q->whereDate('date', $date->toDateString())->with('administrator:id,name')])
            ->get();

        $slots = [];
        foreach ($prescriptions as $p) {
            foreach ($p->schedule ?? [] as $time) {
                /** @var self|null $record */
                $record = $p->administrations->firstWhere('scheduled_time', $time);
                $status = $record->status ?? 'pendiente';
                $slots[] = [
                    'prescription_id' => $p->id,
                    'resident_id' => $p->resident_id,
                    'medication' => $p->medication,
                    'dose' => $p->dose,
                    'time' => $time,
                    'status' => $status,
                    'status_label' => self::STATUSES[$status] ?? $status,
                    'administered_by' => $record?->administrator?->name,
                    'administered_at' => $record?->administered_at?->toIso8601String(),
                    'notes' => $record?->notes,
                ];
            }
        }

        usort($slots, fn ($a, $b) => [$a['time'], $a['resident_id']] <=> [$b['time'], $b['resident_id']]);

        return $slots;
    }

    /** @return BelongsTo<Prescription, $this> */
    public function prescription(): BelongsTo
    {
        return $this->belongsTo(Prescription::class);
    }

    /** @return BelongsTo<User, $this> */
    public function administrator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'administered_by');
    }
}
