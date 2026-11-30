<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Consentimiento de un residente (LFPDPPP). Tipos obligatorios para el ingreso:
 * privacy_notice y sensitive_data.
 */
class Consent extends Model
{
    use BelongsToOrganization, HasFactory;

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
