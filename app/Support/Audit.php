<?php

namespace App\Support;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;

/**
 * Bitácora de accesos y cambios. Úsala al consultar un expediente, exportar datos,
 * firmar cierres, atender solicitudes ARCO, etc.
 *
 *   Audit::log('viewed', $resident, 'consultó el expediente R-014');
 */
class Audit
{
    /** @param  array<string, mixed>  $properties */
    public static function log(string $action, ?Model $subject, string $description, array $properties = []): AuditLog
    {
        return AuditLog::create([
            'user_id' => auth()->id(),
            'action' => $action,
            'subject_type' => $subject ? $subject->getMorphClass() : null,
            'subject_id' => $subject?->getKey(),
            'description' => $description,
            'properties' => $properties ?: null,
            'ip_address' => request()?->ip(),
        ]);
    }
}
