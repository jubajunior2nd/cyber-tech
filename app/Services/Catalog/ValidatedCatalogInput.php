<?php

namespace App\Services\Catalog;

use LogicException;

class ValidatedCatalogInput
{
    /**
     * @param  array<string, mixed>  $input
     * @return array{name: string, description: ?string, brand_id: ?int, category_ids: list<int>, status: string, reason: string, tax_category_id?: ?int}
     */
    public static function product(array $input): array
    {
        $categoryIds = $input['category_ids'] ?? null;

        if (! is_array($categoryIds)) {
            throw new LogicException('Validated product categories are missing.');
        }

        $validated = [
            'name' => self::string($input, 'name'),
            'description' => self::nullableString($input, 'description'),
            'brand_id' => self::nullableInteger($input['brand_id'] ?? null),
            'category_ids' => array_values(array_map(
                static fn (mixed $id): int => self::integer($id),
                $categoryIds,
            )),
            'status' => self::string($input, 'status'),
            'reason' => self::string($input, 'reason'),
        ];

        if (array_key_exists('tax_category_id', $input)) {
            $validated['tax_category_id'] = self::nullableInteger($input['tax_category_id']);
        }

        return $validated;
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array{name: string, description: ?string, is_active: bool, reason: string}
     */
    public static function category(array $input): array
    {
        return [
            'name' => self::string($input, 'name'),
            'description' => self::nullableString($input, 'description'),
            'is_active' => self::boolean($input['is_active'] ?? null),
            'reason' => self::string($input, 'reason'),
        ];
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array{name: string, is_active: bool, reason: string}
     */
    public static function brand(array $input): array
    {
        return [
            'name' => self::string($input, 'name'),
            'is_active' => self::boolean($input['is_active'] ?? null),
            'reason' => self::string($input, 'reason'),
        ];
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array{sku: string, price: string, is_active: bool, options: list<array{name: string, value: string}>, reason: string}
     */
    public static function variant(array $input): array
    {
        $price = $input['price'] ?? null;

        if (! is_string($price) && ! is_int($price)) {
            throw new LogicException('Validated variant price is missing.');
        }

        $options = $input['options'] ?? [];

        if (! is_array($options)) {
            throw new LogicException('Validated variant options are malformed.');
        }

        $validatedOptions = [];

        foreach ($options as $option) {
            if (! is_array($option)) {
                throw new LogicException('Validated variant option is malformed.');
            }

            $validatedOptions[] = [
                'name' => self::string($option, 'name'),
                'value' => self::string($option, 'value'),
            ];
        }

        return [
            'sku' => self::string($input, 'sku'),
            'price' => (string) $price,
            'is_active' => self::boolean($input['is_active'] ?? null),
            'options' => $validatedOptions,
            'reason' => self::string($input, 'reason'),
        ];
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array{alt_text: string, reason: string}
     */
    public static function productMedia(array $input): array
    {
        return [
            'alt_text' => self::string($input, 'alt_text'),
            'reason' => self::string($input, 'reason'),
        ];
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array{reason: string}
     */
    public static function productMediaDeletion(array $input): array
    {
        return ['reason' => self::string($input, 'reason')];
    }

    /**
     * @param  array<string, mixed>  $input
     */
    private static function string(array $input, string $key): string
    {
        $value = $input[$key] ?? null;

        if (! is_string($value)) {
            throw new LogicException("Validated catalog field [{$key}] is malformed.");
        }

        return $value;
    }

    /**
     * @param  array<string, mixed>  $input
     */
    private static function nullableString(array $input, string $key): ?string
    {
        $value = $input[$key] ?? null;

        if ($value !== null && ! is_string($value)) {
            throw new LogicException("Validated catalog field [{$key}] is malformed.");
        }

        return $value;
    }

    private static function nullableInteger(mixed $value): ?int
    {
        return $value === null || $value === '' ? null : self::integer($value);
    }

    private static function integer(mixed $value): int
    {
        if (is_int($value)) {
            return $value;
        }

        if (is_string($value) && ctype_digit($value)) {
            return (int) $value;
        }

        throw new LogicException('Validated catalog identifier is malformed.');
    }

    private static function boolean(mixed $value): bool
    {
        return match ($value) {
            true, 1, '1' => true,
            false, 0, '0' => false,
            default => throw new LogicException('Validated catalog status is malformed.'),
        };
    }
}
