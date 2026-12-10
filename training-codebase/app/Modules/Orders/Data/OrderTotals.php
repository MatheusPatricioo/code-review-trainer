<?php

declare(strict_types=1);

namespace App\Modules\Orders\Data;

use App\Shared\Money;

final readonly class OrderTotals
{
    public function __construct(
        public Money $subtotal,
        public Money $discount,
        public Money $shipping,
        public Money $total,
    ) {}
}
