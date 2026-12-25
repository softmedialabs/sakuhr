<?php

namespace App\Support;

class Money
{
    /**
     * Convert a numeric money value into exact integer minor units (cents/sen).
     */
    public static function toCents(int|float|string|null $value): int
    {
        if ($value === null || $value === '') {
            return 0;
        }

        if (is_int($value)) {
            return $value * 100;
        }

        $normalized = trim((string) $value);

        if (preg_match('/^(-?)(\d+)(?:\.(\d+))?$/', $normalized, $matches) === 1) {
            $sign = $matches[1] === '-' ? -1 : 1;
            $whole = (int) $matches[2];
            $fraction = $matches[3] ?? '';
            $centsPart = (int) str_pad(substr($fraction, 0, 2), 2, '0');
            $roundUp = isset($fraction[2]) && (int) $fraction[2] >= 5 ? 1 : 0;

            return $sign * (($whole * 100) + $centsPart + $roundUp);
        }

        return (int) round(((float) $value) * 100);
    }

    /**
     * Format integer minor units into a plain decimal string for database storage.
     */
    public static function fromCents(int $cents): string
    {
        $sign = $cents < 0 ? '-' : '';
        $absolute = abs($cents);
        $whole = intdiv($absolute, 100);
        $fraction = $absolute % 100;

        return sprintf('%s%d.%02d', $sign, $whole, $fraction);
    }

    /**
     * Format a money value consistently for UI and PDF display.
     */
    public static function format(int|float|string|null $value, string $prefix = 'Rp '): string
    {
        $cents = self::toCents($value);
        $sign = $cents < 0 ? '-' : '';
        $absolute = abs($cents);
        $whole = intdiv($absolute, 100);
        $fraction = $absolute % 100;

        return sprintf('%s%s%s,%02d', $sign, $prefix, number_format($whole, 0, ',', '.'), $fraction);
    }
}
