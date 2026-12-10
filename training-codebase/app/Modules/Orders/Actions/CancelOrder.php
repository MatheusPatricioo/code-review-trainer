<?php

declare(strict_types=1);

namespace App\Modules\Orders\Actions;

use App\Modules\Inventory\Contracts\StockReserver;
use App\Modules\Orders\Enums\OrderStatus;
use App\Modules\Orders\Events\OrderCancelled;
use App\Modules\Orders\Exceptions\OrderCannotBeCancelledException;
use App\Modules\Orders\Models\Order;
use App\Shared\Clock;
use Illuminate\Support\Facades\DB;

final class CancelOrder
{
    public function __construct(
        private readonly StockReserver $stock,
        private readonly Clock $clock,
    ) {}

    public function execute(Order $order): Order
    {
        return DB::transaction(function () use ($order): Order {
            $order = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();

            if (! $order->status->canBeCancelled()) {
                throw OrderCannotBeCancelledException::becauseOfStatus($order->status);
            }

            $windowHours = (int) config('orders.cancellation_window_hours');

            if ($order->status === OrderStatus::Paid && $order->paid_at->addHours($windowHours)->isBefore($this->clock->now())) {
                throw OrderCannotBeCancelledException::becauseTheWindowClosed($windowHours);
            }

            $wasPaid = $order->status === OrderStatus::Paid;
            $order->update(['status' => OrderStatus::Cancelled, 'cancelled_at' => $this->clock->now()]);
            $this->stock->release($order->id);

            OrderCancelled::dispatch($order->id, $wasPaid);

            return $order;
        });
    }
}
