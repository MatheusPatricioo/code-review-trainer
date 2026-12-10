<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Listeners;

use App\Modules\Notifications\Mail\OrderStatusMail;
use App\Modules\Orders\Contracts\OrderLookup;
use App\Modules\Orders\Events\OrderCancelled;
use App\Modules\Users\Contracts\CustomerDirectory;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Mail;

final class SendOrderCancelledEmail implements ShouldQueue
{
    public function __construct(
        private readonly OrderLookup $orders,
        private readonly CustomerDirectory $customers,
    ) {}

    public function handle(OrderCancelled $event): void
    {
        $order = $this->orders->find($event->orderId);
        $customer = $order === null ? null : $this->customers->find($order->customerId);

        if ($customer === null) {
            return;
        }

        $body = $event->wasPaid
            ? 'Your order was cancelled. The refund goes back to your card in up to 7 business days.'
            : 'Your order was cancelled. Nothing was charged.';

        Mail::to($customer->email)->send(new OrderStatusMail($customer, $event->orderId, 'cancelled', $body));
    }
}
