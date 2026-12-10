<?php

declare(strict_types=1);

namespace App\Modules\Orders\Contracts;

use App\Modules\Orders\Data\OrderSummary;

interface OrderLookup
{
    public function find(int $orderId): ?OrderSummary;

    public function markPaid(int $orderId): void;

    public function markPaymentFailed(int $orderId): void;
}
