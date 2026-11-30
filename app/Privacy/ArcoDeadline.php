<?php

namespace App\Privacy;

use Carbon\CarbonImmutable;
use DateTimeInterface;

/**
 * Plazo para comunicar la respuesta a una solicitud ARCO: 20 días hábiles
 * (lunes a viernes) contados a partir del día siguiente a la recepción.
 *
 *   ArcoDeadline::for('2026-12-01')  // 2026-12-29
 */
class ArcoDeadline
{
    public const BUSINESS_DAYS = 20;

    public static function for(DateTimeInterface|string $receivedOn, int $businessDays = self::BUSINESS_DAYS): CarbonImmutable
    {
        $date = CarbonImmutable::parse($receivedOn)->startOfDay();
        $added = 0;

        while ($added < $businessDays) {
            $date = $date->addDay();

            if (! $date->isWeekend()) {
                $added++;
            }
        }

        return $date;
    }
}
