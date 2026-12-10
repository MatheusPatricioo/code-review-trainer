<?php

declare(strict_types=1);

namespace Tests\Unit\Shared;

use App\Shared\Money;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class MoneyTest extends TestCase
{
    public function test_adds_amounts_of_the_same_currency(): void
    {
        $this->assertSame(1550, Money::ofCents(1000)->plus(Money::ofCents(550))->cents);
    }

    public function test_refuses_to_add_amounts_of_different_currencies(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Money::ofCents(1000, 'BRL')->plus(Money::ofCents(1000, 'USD'));
    }

    public function test_a_percentage_rounds_half_up_to_the_cent(): void
    {
        $this->assertSame(105, Money::ofCents(1045)->percent(10)->cents);
    }

    public function test_formats_with_the_brazilian_decimal_comma(): void
    {
        $this->assertSame('BRL 1.234,50', Money::ofCents(123450)->format());
    }
}
