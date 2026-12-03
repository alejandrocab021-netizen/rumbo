<?php

namespace App\Privacy;

use App\Models\Consent;
use App\Models\Resident;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Consentimientos "al día": el residente activo tiene otorgados y sin revocar
 * los dos consentimientos obligatorios (Consent::REQUIRED).
 */
class ConsentCompliance
{
    /** @return Builder<Resident> */
    public static function compliantQuery(): Builder
    {
        $query = Resident::query()->active();

        foreach (Consent::REQUIRED as $type) {
            $query->whereHas('consents', fn (Builder $q) => $q
                ->where('type', $type)
                ->where('granted', true)
                ->whereNull('revoked_at'));
        }

        return $query;
    }

    /** @return array{compliant: int, active: int} */
    public static function summary(): array
    {
        return [
            'compliant' => self::compliantQuery()->count(),
            'active' => Resident::query()->active()->count(),
        ];
    }

    /**
     * Residentes activos sin los consentimientos obligatorios completos.
     *
     * @return Collection<int, Resident>
     */
    public static function missing(int $limit = 50): Collection
    {
        $ids = self::compliantQuery()->select('residents.id');

        return Resident::query()->active()
            ->whereNotIn('id', $ids)
            ->with(['consents' => fn ($q) => $q->whereIn('type', Consent::REQUIRED)->where('granted', true)->whereNull('revoked_at')])
            ->orderBy('folio')
            ->limit($limit)
            ->get();
    }

    /**
     * Tipos obligatorios que le faltan a un residente (con 'consents' cargado como en missing()).
     *
     * @return list<string>
     */
    public static function missingTypes(Resident $resident): array
    {
        $have = $resident->consents->pluck('type')->all();

        return array_values(array_diff(Consent::REQUIRED, $have));
    }
}
