<?php

declare(strict_types=1);

namespace App\Modules\Orders\Data;

use App\Modules\Orders\Enums\OrderStatus;
use App\Shared\Money;

/**
 * What other modules may know about an order.
 */
final readonly class OrderSummary
{
    public function __construct(
        public int $id,
        public int $customerId,
        public OrderStatus $status,
        public Money $total,
        public string $idempotencyKey,
    ) {}
}
