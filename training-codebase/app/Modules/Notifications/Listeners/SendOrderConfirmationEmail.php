<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Listeners;

use App\Modules\Notifications\Mail\OrderConfirmationMail;
use App\Modules\Orders\Contracts\OrderLookup;
use App\Modules\Orders\Events\OrderPlaced;
use App\Modules\Users\Contracts\CustomerDirectory;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Mail;

final class SendOrderConfirmationEmail implements ShouldQueue
{
    public function __construct(
        private readonly OrderLookup $orders,
        private readonly CustomerDirectory $customers,
    ) {}

    public function handle(OrderPlaced $event): void
    {
        $order = $this->orders->find($event->orderId);
        $customer = $order === null ? null : $this->customers->find($order->customerId);

        if ($order === null || $customer === null) {
            return;
        }

        Mail::to($customer->email)->send(new OrderConfirmationMail($customer, $order));
    }
}
