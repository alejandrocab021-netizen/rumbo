<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Consentimiento de un residente (LFPDPPP). Tipos obligatorios para el ingreso:
 * privacy_notice y sensitive_data.
 *
 * @property int $id
 * @property int $resident_id
 * @property string $type
 * @property bool $granted
 * @property array<string, mixed>|null $details
 * @property string|null $notice_version
 * @property string|null $signature_path
 * @property int|null $recorded_by
 * @property CarbonImmutable|null $granted_at
 * @property CarbonImmutable|null $revoked_at
 */
class Consent extends Model
{
    use BelongsToOrganization;

    public const TYPES = [
        'privacy_notice' => 'Aviso de privacidad',
        'sensitive_data' => 'Tratamiento de datos sensibles de salud',
        'voluntary_purposes' => 'Finalidades voluntarias',
        'share_family' => 'Compartir información con el familiar designado',
    ];

    public const REQUIRED = ['privacy_notice', 'sensitive_data'];

    protected $guarded = ['id', 'organization_id'];

    protected function casts(): array
    {
        return [
            'granted' => 'boolean',
            'details' => 'array',
            'granted_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Resident, $this> */
    public function resident(): BelongsTo
    {
        return $this->belongsTo(Resident::class);
    }
}
