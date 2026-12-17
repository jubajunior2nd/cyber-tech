<?php

namespace App\Support;

use LogicException;

final class ShopCurrency
{
    public static function code(): string
    {
        $currency = config('shop.currency');

        if (! is_string($currency) || ! preg_match('/^[A-Z]{3}$/D', $currency)) {
            throw new LogicException('The configured shop currency must be an uppercase ISO 4217 code.');
        }

        return $currency;
    }
}
