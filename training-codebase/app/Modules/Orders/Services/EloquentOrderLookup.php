<?php

declare(strict_types=1);

namespace App\Modules\Orders\Services;

use App\Modules\Orders\Contracts\OrderLookup;
use App\Modules\Orders\Data\OrderSummary;
use App\Modules\Orders\Enums\OrderStatus;
use App\Modules\Orders\Models\Order;
use App\Shared\Clock;

final class EloquentOrderLookup implements OrderLookup
{
    public function __construct(private readonly Clock $clock) {}

    public function find(int $orderId): ?OrderSummary
    {
        $order = Order::query()->find($orderId);

        return $order === null ? null : new OrderSummary($order->id, $order->customer_id, $order->status, $order->total(), $order->idempotency_key);
    }

    public function markPaid(int $orderId): void
    {
        // A late "paid" never reopens a cancelled order.
        Order::query()
            ->whereKey($orderId)
            ->where('status', OrderStatus::AwaitingPayment)
            ->update(['status' => OrderStatus::Paid, 'paid_at' => $this->clock->now()]);
    }

    public function markPaymentFailed(int $orderId): void
    {
        Order::query()
            ->whereKey($orderId)
            ->where('status', OrderStatus::AwaitingPayment)
            ->update(['status' => OrderStatus::PaymentFailed]);
    }
}
