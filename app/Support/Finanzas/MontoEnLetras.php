<?php

namespace App\Support\Finanzas;

use InvalidArgumentException;

/**
 * Convierte importes a letra en español de México, como se escriben en recibos:
 *
 *   MontoEnLetras::pesos(2000)       // "DOS MIL PESOS 00/100 M.N."
 *   MontoEnLetras::pesos(1521.5)     // "MIL QUINIENTOS VEINTIÚN PESOS 50/100 M.N."
 *   MontoEnLetras::pesos(1000000)    // "UN MILLÓN DE PESOS 00/100 M.N."
 */
class MontoEnLetras
{
    private const UNITS = [
        '', 'uno', 'dos', 'tres', 'cuatro', 'cinco', 'seis', 'siete', 'ocho', 'nueve',
        'diez', 'once', 'doce', 'trece', 'catorce', 'quince', 'dieciséis', 'diecisiete', 'dieciocho', 'diecinueve',
        'veinte', 'veintiuno', 'veintidós', 'veintitrés', 'veinticuatro', 'veinticinco', 'veintiséis', 'veintisiete', 'veintiocho', 'veintinueve',
    ];

    private const TENS = [3 => 'treinta', 4 => 'cuarenta', 5 => 'cincuenta', 6 => 'sesenta', 7 => 'setenta', 8 => 'ochenta', 9 => 'noventa'];

    private const HUNDREDS = [
        1 => 'ciento', 2 => 'doscientos', 3 => 'trescientos', 4 => 'cuatrocientos', 5 => 'quinientos',
        6 => 'seiscientos', 7 => 'setecientos', 8 => 'ochocientos', 9 => 'novecientos',
    ];

    public static function pesos(float|int|string $amount): string
    {
        $cents = (int) round(((float) $amount) * 100);

        if ($cents < 0) {
            throw new InvalidArgumentException('El importe no puede ser negativo.');
        }

        $integer = intdiv($cents, 100);
        $fraction = $cents % 100;

        if ($integer === 0) {
            $words = 'cero pesos';
        } elseif ($integer === 1) {
            $words = 'un peso';
        } else {
            $words = self::number($integer);
            // "un millón de pesos", "dos millones de pesos"
            $words .= ($integer % 1_000_000 === 0) ? ' de pesos' : ' pesos';
        }

        return mb_strtoupper($words).' '.str_pad((string) $fraction, 2, '0', STR_PAD_LEFT).'/100 M.N.';
    }

    /** Número entero en letra, con apócope final ("veintiún", "un") como se usa antes de un sustantivo. */
    public static function number(int $n, bool $apocope = true): string
    {
        if ($n === 0) {
            return 'cero';
        }

        if ($n >= 1_000_000_000_000) {
            throw new InvalidArgumentException('Importe fuera de rango.');
        }

        $parts = [];

        $millions = intdiv($n, 1_000_000);
        $rest = $n % 1_000_000;

        if ($millions > 0) {
            $parts[] = $millions === 1 ? 'un millón' : self::upToMillion($millions, true).' millones';
        }

        if ($rest > 0) {
            $parts[] = self::upToMillion($rest, $apocope);
        }

        return implode(' ', $parts);
    }

    private static function upToMillion(int $n, bool $apocope): string
    {
        $thousands = intdiv($n, 1000);
        $rest = $n % 1000;
        $parts = [];

        if ($thousands > 0) {
            $parts[] = $thousands === 1 ? 'mil' : self::upToThousand($thousands, true).' mil';
        }

        if ($rest > 0) {
            $parts[] = self::upToThousand($rest, $apocope);
        }

        return implode(' ', $parts);
    }

    private static function upToThousand(int $n, bool $apocope): string
    {
        if ($n === 100) {
            return 'cien';
        }

        $hundreds = intdiv($n, 100);
        $rest = $n % 100;
        $parts = [];

        if ($hundreds > 0) {
            $parts[] = self::HUNDREDS[$hundreds];
        }

        if ($rest > 0) {
            $parts[] = self::upToHundred($rest, $apocope);
        }

        return implode(' ', $parts);
    }

    private static function upToHundred(int $n, bool $apocope): string
    {
        if ($n < 30) {
            $word = self::UNITS[$n];

            if ($apocope && $n === 1) {
                return 'un';
            }

            if ($apocope && $n === 21) {
                return 'veintiún';
            }

            return $word;
        }

        $tens = intdiv($n, 10);
        $units = $n % 10;

        if ($units === 0) {
            return self::TENS[$tens];
        }

        $unit = ($apocope && $units === 1) ? 'un' : self::UNITS[$units];

        return self::TENS[$tens].' y '.$unit;
    }
}
