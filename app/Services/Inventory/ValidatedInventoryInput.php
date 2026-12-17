<?php

namespace App\Services\Inventory;

use LogicException;

class ValidatedInventoryInput
{
    /**
     * @param  array<string, mixed>  $input
     * @return array{quantity_delta: int, reason: string}
     */
    public static function adjustment(array $input): array
    {
        $delta = $input['quantity_delta'] ?? null;
        $reason = $input['reason'] ?? null;

        if (
            (! is_int($delta) && (! is_string($delta) || filter_var($delta, FILTER_VALIDATE_INT) === false))
            || ! is_string($reason)
        ) {
            throw new LogicException('Validated inventory adjustment data is malformed.');
        }

        return [
            'quantity_delta' => (int) $delta,
            'reason' => $reason,
        ];
    }
}
