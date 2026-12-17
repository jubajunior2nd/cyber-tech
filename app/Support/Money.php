<?php

namespace App\Support;

use LogicException;

final class Money
{
    public static function toMinorUnits(string $amount): int
    {
        if (! preg_match('/^(0|[1-9]\d{0,9})(?:\.(\d{1,2}))?$/D', $amount, $matches)) {
            throw new LogicException('A monetary value must be a non-negative DECIMAL(12,2) string.');
        }

        $fraction = str_pad($matches[2] ?? '', 2, '0');

        return ((int) $matches[1] * 100) + (int) $fraction;
    }

    public static function multiplyDecimal(string $amount, int $quantity): int
    {
        if ($quantity < 1 || $quantity > 99) {
            throw new LogicException('A cart quantity must be between 1 and 99.');
        }

        return self::toMinorUnits($amount) * $quantity;
    }

    public static function format(int $minorUnits): string
    {
        if ($minorUnits < 0) {
            throw new LogicException('Negative cart totals are not supported.');
        }

        return intdiv($minorUnits, 100).'.'.str_pad((string) ($minorUnits % 100), 2, '0', STR_PAD_LEFT);
    }

    public static function taxIncluded(int $grossMinorUnits, string $rate): int
    {
        $rateBasisPoints = self::toMinorUnits($rate);

        return self::roundedRatio($grossMinorUnits, $rateBasisPoints, 10000 + $rateBasisPoints);
    }

    public static function taxAdded(int $netMinorUnits, string $rate): int
    {
        $rateBasisPoints = self::toMinorUnits($rate);

        return self::roundedRatio($netMinorUnits, $rateBasisPoints, 10000);
    }

    private static function roundedRatio(int $amount, int $numerator, int $denominator): int
    {
        if ($amount < 0 || $numerator < 0 || $numerator > $denominator || $denominator < 1) {
            throw new LogicException('Invalid amount or tax ratio.');
        }

        $whole = intdiv($amount, $denominator) * $numerator;
        $remainder = $amount % $denominator;
        $roundedRemainder = intdiv((2 * $remainder * $numerator) + $denominator, 2 * $denominator);

        return $whole + $roundedRemainder;
    }
}
