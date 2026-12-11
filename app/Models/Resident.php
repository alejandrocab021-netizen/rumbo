<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Carbon\CarbonImmutable;
use Database\Factories\ResidentFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Residente (paciente) de un centro. Modelo compartido: el módulo de Residentes
 * lo amplía; Finanzas y Privacidad lo referencian.
 *
 * @property int $id
 * @property string $folio
 * @property string $first_name
 * @property string $last_name
 * @property string $status
 * @property CarbonImmutable|null $birth_date
 * @property CarbonImmutable $admission_date
 * @property CarbonImmutable|null $discharge_date
 * @property string|null $admission_type
 * @property int|null $residence_area_id
 * @property int|null $bed_id
 * @property string|null $primary_substance
 * @property string|null $admission_reason
 * @property int|null $therapist_id
 * @property int|null $physician_id
 * @property string|null $monthly_fee
 * @property int $program_weeks
 * @property CarbonImmutable|null $planned_discharge_date
 * @property string|null $discharge_reason
 * @property string|null $email
 * @property string|null $curp
 * @property string|null $photo_path
 * @property array<string, string>|null $address_parts
 */
class Resident extends Model
{
    /** @use HasFactory<ResidentFactory> */
    use BelongsToOrganization, HasFactory;

    public const STATUSES = [
        'valoracion' => 'En valoración',
        'tratamiento' => 'En tratamiento',
        'egresado' => 'Egresado',
        'baja' => 'Baja',
    ];

    protected $guarded = ['id', 'organization_id'];

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'admission_date' => 'date',
            'discharge_date' => 'date',
            'planned_discharge_date' => 'date',
            'address' => 'encrypted',
            'address_parts' => 'encrypted:array',
            'email' => 'encrypted',
            'curp' => 'encrypted',
            // Módulo Residencia
            'primary_substance' => 'encrypted',
            'admission_reason' => 'encrypted',
            'discharge_reason' => 'encrypted',
            'monthly_fee' => 'decimal:2',
            'program_weeks' => 'integer',
        ];
    }

    /** CURP mexicana (RENAPO): 18 caracteres con fecha, sexo (H, M o X) y entidad válidos. */
    public const CURP_PATTERN = '/^[A-Z][AEIOUX][A-Z]{2}\d{2}(0[1-9]|1[0-2])(0[1-9]|[12]\d|3[01])[HMX](AS|BC|BS|CC|CL|CM|CS|CH|DF|DG|GT|GR|HG|JC|MC|MN|MS|NT|NL|OC|PL|QT|QR|SP|SL|SR|TC|TS|TL|VZ|YN|ZS|NE)[B-DF-HJ-NP-TV-Z]{3}[A-Z\d]\d$/';

    /** Campos del domicilio desglosado, en el orden de captura. */
    public const ADDRESS_FIELDS = [
        'neighborhood' => 'colonia',
        'postal_code' => 'código postal',
        'street' => 'calle',
        'cross_streets' => 'cruzamientos',
        'block' => 'manzana',
        'lot' => 'lote',
        'exterior_number' => 'número exterior',
        'interior_number' => 'número interior',
    ];

    /**
     * Domicilio en una línea: "Calle 10 #45 Int. 2, entre 21 y 23, Mz. 4, Lt. 7, Col. Centro, C.P. 97000".
     *
     * @param  array<string, string|null>  $parts
     */
    public static function formatAddress(array $parts): ?string
    {
        $street = trim(implode(' ', array_filter([
            $parts['street'] ?? null,
            filled($parts['exterior_number'] ?? null) ? '#'.$parts['exterior_number'] : null,
            filled($parts['interior_number'] ?? null) ? 'Int. '.$parts['interior_number'] : null,
        ])));

        $line = implode(', ', array_filter([
            $street,
            filled($parts['cross_streets'] ?? null) ? 'entre '.$parts['cross_streets'] : null,
            filled($parts['block'] ?? null) ? 'Mz. '.$parts['block'] : null,
            filled($parts['lot'] ?? null) ? 'Lt. '.$parts['lot'] : null,
            filled($parts['neighborhood'] ?? null) ? 'Col. '.$parts['neighborhood'] : null,
            filled($parts['postal_code'] ?? null) ? 'C.P. '.$parts['postal_code'] : null,
        ]));

        return $line !== '' ? $line : null;
    }

    public function fullName(): string
    {
        return trim($this->first_name.' '.$this->last_name);
    }

    /** Nombre corto para listados: "Luis A." */
    public function shortName(): string
    {
        return trim($this->first_name.' '.mb_substr($this->last_name, 0, 1).'.');
    }

    public function isActive(): bool
    {
        return in_array($this->status, ['valoracion', 'tratamiento'], true);
    }

    /** @param Builder<self> $query */
    public function scopeActive($query): void
    {
        $query->whereIn('status', ['valoracion', 'tratamiento']);
    }

    /**
     * Activos que aún no tienen valoración médica realizada, del médico dado o sin médico asignado.
     *
     * @param  Builder<self>  $query
     */
    public function scopePendingMedicalAssessment($query, int $physicianId): void
    {
        $query->active()
            ->where(fn ($q) => $q->where('physician_id', $physicianId)->orWhereNull('physician_id'))
            ->whereDoesntHave('clinicalSessions', fn ($q) => $q->where('type', 'valoracion_medica')->where('attendance', 'asistio'));
    }

    /** @return HasMany<Consent, $this> */
    public function consents(): HasMany
    {
        return $this->hasMany(Consent::class);
    }

    // ---- Módulo Residencia (relaciones) ----

    public const ADMISSION_TYPES = [
        'voluntario' => 'Voluntario',
        'familiar' => 'Referido por un familiar',
        'institucion' => 'Canalizado por una institución',
    ];

    /** @return BelongsTo<ResidenceArea, $this> */
    public function area(): BelongsTo
    {
        return $this->belongsTo(ResidenceArea::class, 'residence_area_id');
    }

    /** @return BelongsTo<Bed, $this> */
    public function bed(): BelongsTo
    {
        return $this->belongsTo(Bed::class);
    }

    /** @return BelongsTo<User, $this> */
    public function therapist(): BelongsTo
    {
        return $this->belongsTo(User::class, 'therapist_id');
    }

    /** @return BelongsTo<User, $this> */
    public function physician(): BelongsTo
    {
        return $this->belongsTo(User::class, 'physician_id');
    }

    /** @return HasMany<TreatmentPlanItem, $this> */
    public function planItems(): HasMany
    {
        return $this->hasMany(TreatmentPlanItem::class);
    }

    /** @return HasOne<MedicalHistory, $this> */
    public function medicalHistory(): HasOne
    {
        return $this->hasOne(MedicalHistory::class);
    }

    /** @return HasMany<MedicalAssessment, $this> */
    public function medicalAssessments(): HasMany
    {
        return $this->hasMany(MedicalAssessment::class);
    }

    /** @return HasMany<ClinicalSession, $this> */
    public function clinicalSessions(): HasMany
    {
        return $this->hasMany(ClinicalSession::class);
    }

    /** @return HasMany<ResidentAppointment, $this> */
    public function appointments(): HasMany
    {
        return $this->hasMany(ResidentAppointment::class);
    }

    // ---- Módulo de ingreso ----

    /** @return HasMany<ResidentFamilyMember, $this> */
    public function familyMembers(): HasMany
    {
        return $this->hasMany(ResidentFamilyMember::class)->orderBy('sort_order')->orderBy('id');
    }

    /** @return HasMany<ResidentRequirement, $this> */
    public function requirements(): HasMany
    {
        return $this->hasMany(ResidentRequirement::class);
    }

    /** @return HasMany<ResidentPhoto, $this> */
    public function photos(): HasMany
    {
        return $this->hasMany(ResidentPhoto::class);
    }

    /** @return HasMany<ToxicologyTest, $this> */
    public function toxicologyTests(): HasMany
    {
        return $this->hasMany(ToxicologyTest::class);
    }

    /** @return HasMany<ResidentOuting, $this> */
    public function outings(): HasMany
    {
        return $this->hasMany(ResidentOuting::class);
    }

    /** @return HasMany<ResidentCharge, $this> */
    public function charges(): HasMany
    {
        return $this->hasMany(ResidentCharge::class);
    }

    /** Duración en semanas entre el ingreso y la salida programada (1..104), para el avance del programa. */
    public static function weeksUntil(string $admissionDate, string $plannedDischarge): int
    {
        $days = (int) CarbonImmutable::parse($admissionDate)->diffInDays(CarbonImmutable::parse($plannedDischarge), false);

        return max(1, min(104, (int) ceil(max(1, $days) / 7)));
    }

    /** @return HasMany<Prescription, $this> */
    public function prescriptions(): HasMany
    {
        return $this->hasMany(Prescription::class);
    }

    /**
     * Personal asignado: terapeuta, médico responsable o responsable de un elemento
     * activo del plan de tratamiento.
     */
    public function isAssignedTo(User $user): bool
    {
        if ($this->therapist_id === $user->id || $this->physician_id === $user->id) {
            return true;
        }

        return $this->planItems()
            ->where('responsible_id', $user->id)
            ->where('status', '!=', 'concluida')
            ->exists();
    }

    /** Semana actual del programa (1..program_weeks). */
    public function programWeek(): int
    {
        $end = $this->discharge_date ?? now();
        $days = (int) $this->admission_date->startOfDay()->diffInDays($end->startOfDay(), false);

        return max(1, min($this->program_weeks ?: 12, intdiv(max(0, $days), 7) + 1));
    }
}
