<?php

namespace App\Support;

use App\Support\Tenancy\CurrentOrganization;
use Illuminate\Support\Facades\DB;
use LogicException;

/**
 * Folios consecutivos por centro, seguros ante peticiones simultáneas
 * (SELECT ... FOR UPDATE dentro de una transacción).
 *
 *   Folio::next('receipt')                    // 42
 *   Folio::format('resident', 'R-', 3)        // "R-023"
 *
 * Llaves usadas: resident, receipt, arco. Los recibos arrancan en organizations.receipt_start_folio.
 */
class Folio
{
    public static function next(string $key, int $startAt = 1): int
    {
        $orgId = app(CurrentOrganization::class)->id()
            ?? throw new LogicException('No hay un centro activo para generar folios.');

        return DB::transaction(function () use ($orgId, $key, $startAt) {
            DB::table('folio_counters')->insertOrIgnore([
                'organization_id' => $orgId,
                'key' => $key,
                'last_value' => max(0, $startAt - 1),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $row = DB::table('folio_counters')
                ->where('organization_id', $orgId)
                ->where('key', $key)
                ->lockForUpdate()
                ->first();

            $next = $row->last_value + 1;

            DB::table('folio_counters')->where('id', $row->id)->update([
                'last_value' => $next,
                'updated_at' => now(),
            ]);

            return $next;
        });
    }

    public static function format(string $key, string $prefix, int $pad = 3, int $startAt = 1): string
    {
        return $prefix.str_pad((string) self::next($key, $startAt), $pad, '0', STR_PAD_LEFT);
    }
}
