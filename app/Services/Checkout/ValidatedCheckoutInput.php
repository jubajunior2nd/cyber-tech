<?php

namespace App\Services\Checkout;

use LogicException;

class ValidatedCheckoutInput
{
    /**
     * @param  array<string, mixed>  $input
     * @return array{flat_rate: string, delivery_estimate: string, tax_rate: string, tax_inclusive: bool, reason: string}
     */
    public static function shipping(array $input): array
    {
        return [
            'flat_rate' => self::string($input, 'flat_rate'),
            'delivery_estimate' => self::string($input, 'delivery_estimate'),
            'tax_rate' => self::string($input, 'tax_rate'),
            'tax_inclusive' => self::boolean($input, 'tax_inclusive'),
            'reason' => self::string($input, 'reason'),
        ];
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array{code: string, name: string, rate: string, is_active: bool, reason: string}
     */
    public static function taxCategory(array $input): array
    {
        return [
            'code' => self::string($input, 'code'),
            'name' => self::string($input, 'name'),
            'rate' => self::string($input, 'rate'),
            'is_active' => self::boolean($input, 'is_active'),
            'reason' => self::string($input, 'reason'),
        ];
    }

    /**
     * @param  array<string, mixed>  $input
     */
    private static function string(array $input, string $key): string
    {
        $value = $input[$key] ?? null;

        if (! is_string($value)) {
            throw new LogicException("Validated checkout field [{$key}] is malformed.");
        }

        return $value;
    }

    /**
     * @param  array<string, mixed>  $input
     */
    private static function boolean(array $input, string $key): bool
    {
        return match ($input[$key] ?? null) {
            true, 1, '1' => true,
            false, 0, '0' => false,
            default => throw new LogicException("Validated checkout field [{$key}] is malformed."),
        };
    }
}
