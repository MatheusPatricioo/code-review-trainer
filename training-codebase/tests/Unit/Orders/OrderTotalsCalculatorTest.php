<?php

declare(strict_types=1);

namespace Tests\Unit\Orders;

use App\Modules\Orders\Models\Coupon;
use App\Modules\Orders\Services\OrderTotalsCalculator;
use App\Shared\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderTotalsCalculatorTest extends TestCase
{
    use RefreshDatabase;

    private OrderTotalsCalculator $calculator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->calculator = $this->app->make(OrderTotalsCalculator::class);
        Coupon::query()->create(['code' => 'WELCOME10', 'percentage' => 10, 'expires_at' => '2026-12-31']);
    }

    public function test_charges_shipping_below_the_free_shipping_threshold(): void
    {
        $totals = $this->calculator->calculate([['price' => Money::ofCents(10000), 'quantity' => 2]], 'BRL', null);

        $this->assertSame([20000, 2500, 22500], [$totals->subtotal->cents, $totals->shipping->cents, $totals->total->cents]);
    }

    public function test_ships_for_free_from_the_threshold_on(): void
    {
        $totals = $this->calculator->calculate([['price' => Money::ofCents(15000), 'quantity' => 2]], 'BRL', null);

        $this->assertSame(0, $totals->shipping->cents);
    }

    public function test_free_shipping_looks_at_the_subtotal_before_the_coupon(): void
    {
        $totals = $this->calculator->calculate([['price' => Money::ofCents(30000), 'quantity' => 1]], 'BRL', 'welcome10');

        $this->assertSame([3000, 0, 27000], [$totals->discount->cents, $totals->shipping->cents, $totals->total->cents]);
    }
}
