<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Database\Factories\PrescriptionFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Prescripción médica de un residente. Medicamento, dosis e indicaciones van cifrados.
 *
 * @property int $id
 * @property int $resident_id
 * @property string $medication
 * @property string $dose
 * @property list<string> $schedule
 * @property CarbonImmutable $start_date
 * @property CarbonImmutable|null $end_date
 * @property string|null $instructions
 * @property bool $active
 * @property int|null $inventory_item_id
 */
class Prescription extends Model
{
    /** @use HasFactory<PrescriptionFactory> */
    use BelongsToOrganization, HasFactory;

    protected $guarded = ['id', 'organization_id'];

    protected function casts(): array
    {
        return [
            'medication' => 'encrypted',
            'dose' => 'encrypted',
            'instructions' => 'encrypted',
            'schedule' => 'array',
            'start_date' => 'date',
            'end_date' => 'date',
            'active' => 'boolean',
        ];
    }

    /** @return BelongsTo<Resident, $this> */
    public function resident(): BelongsTo
    {
        return $this->belongsTo(Resident::class);
    }

    /** @return BelongsTo<User, $this> */
    public function prescriber(): BelongsTo
    {
        return $this->belongsTo(User::class, 'prescribed_by');
    }

    /** @return BelongsTo<InventoryItem, $this> */
    public function inventoryItem(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class);
    }

    /**
     * Salidas de inventario con las que se ha surtido esta receta.
     *
     * @return HasMany<InventoryMovement, $this>
     */
    public function dispensations(): HasMany
    {
        return $this->hasMany(InventoryMovement::class);
    }

    /** @return HasMany<MedicationAdministration, $this> */
    public function administrations(): HasMany
    {
        return $this->hasMany(MedicationAdministration::class);
    }

    /** Vigente en la fecha dada (activa y dentro de sus fechas). */
    public function appliesOn(CarbonInterface $date): bool
    {
        $day = $date->toDateString();

        return $this->active
            && $this->start_date->toDateString() <= $day
            && ($this->end_date === null || $this->end_date->toDateString() >= $day);
    }

    /** @param Builder<self> $query */
    public function scopeActiveOn($query, CarbonInterface $date): void
    {
        $day = $date->toDateString();
        $query->where('active', true)
            ->whereDate('start_date', '<=', $day)
            ->where(fn ($q) => $q->whereNull('end_date')->orWhereDate('end_date', '>=', $day));
    }
}
