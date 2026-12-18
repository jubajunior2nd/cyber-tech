<?php

namespace Tests\Unit;

use App\Support\Money;
use LogicException;
use PHPUnit\Framework\TestCase;

class MoneyTest extends TestCase
{
    public function test_money_is_converted_to_minor_units_without_float_arithmetic(): void
    {
        $this->assertSame(0, Money::toMinorUnits('0'));
        $this->assertSame(1001, Money::toMinorUnits('10.01'));
        $this->assertSame(2002, Money::multiplyDecimal('10.01', 2));
        $this->assertSame('10.01', Money::format(1001));
    }

    public function test_inclusive_and_added_tax_use_half_up_rounding(): void
    {
        $this->assertSame(4762, Money::taxIncluded(100000, '5.00'));
        $this->assertSame(75, Money::taxAdded(1001, '7.50'));
    }

    public function test_invalid_money_values_are_rejected(): void
    {
        $this->expectException(LogicException::class);
        Money::toMinorUnits('-1.00');
    }

    public function test_invalid_quantities_are_rejected(): void
    {
        $this->expectException(LogicException::class);
        Money::multiplyDecimal('10.01', 0);
    }
}
