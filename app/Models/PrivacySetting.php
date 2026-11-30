<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Model;

/**
 * Medidas de seguridad que el centro marca manualmente (una fila por centro).
 *
 * @property bool $processor_contract_signed
 * @property bool $legal_review_done
 */
class PrivacySetting extends Model
{
    use BelongsToOrganization;

    protected $guarded = ['id', 'organization_id'];

    protected $attributes = [
        'processor_contract_signed' => false,
        'legal_review_done' => false,
    ];

    protected function casts(): array
    {
        return [
            'processor_contract_signed' => 'boolean',
            'legal_review_done' => 'boolean',
        ];
    }

    /** Configuración del centro activo (sin guardarla si no existe). */
    public static function forCurrent(): self
    {
        return self::query()->first() ?? new self;
    }
}
