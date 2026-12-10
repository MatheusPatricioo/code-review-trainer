<?php

declare(strict_types=1);

namespace App\Modules\Orders\Services;

use App\Modules\Orders\Data\OrderTotals;
use App\Modules\Orders\Services\Coupons\CouponBook;
use App\Shared\Money;

/**
 * Subtotal, coupon discount, shipping and total of an order. Also used to show the cart before checkout.
 */
final class OrderTotalsCalculator
{
    public function __construct(private readonly CouponBook $coupons) {}

    /**
     * @param  list<array{price: Money, quantity: int}>  $lines
     */
    public function calculate(array $lines, string $currency, ?string $couponCode): OrderTotals
    {
        $subtotal = Money::zero($currency);

        foreach ($lines as $line) {
            $subtotal = $subtotal->plus($line['price']->times($line['quantity']));
        }

        $discount = $couponCode === null ? Money::zero($currency) : $subtotal->percent($this->coupons->percentageOf($couponCode));

        // Free shipping looks at the subtotal before the discount.
        $shipping = $subtotal->cents >= (int) config('orders.free_shipping_from_cents')
            ? Money::zero($currency)
            : Money::ofCents((int) config('orders.shipping_cents'), $currency);

        return new OrderTotals($subtotal, $discount, $shipping, $subtotal->minus($discount)->plus($shipping));
    }
}
