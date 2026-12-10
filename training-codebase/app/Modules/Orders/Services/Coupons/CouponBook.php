<?php

declare(strict_types=1);

namespace App\Modules\Orders\Services\Coupons;

use App\Modules\Orders\Exceptions\InvalidCouponException;
use App\Modules\Orders\Models\Coupon;
use App\Shared\Clock;

final class CouponBook
{
    public function __construct(private readonly Clock $clock) {}

    /**
     * @throws InvalidCouponException
     */
    public function percentageOf(string $code): int
    {
        $coupon = Coupon::query()->where('code', strtoupper($code))->first();

        if ($coupon === null || $coupon->expires_at->isBefore($this->clock->now())) {
            throw InvalidCouponException::forCode($code);
        }

        return $coupon->percentage;
    }
}
