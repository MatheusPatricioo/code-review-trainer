<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Listeners;

use App\Modules\Notifications\Mail\OrderStatusMail;
use App\Modules\Orders\Contracts\OrderLookup;
use App\Modules\Payments\Events\PaymentFailed;
use App\Modules\Users\Contracts\CustomerDirectory;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Mail;

final class SendPaymentFailedEmail implements ShouldQueue
{
    public function __construct(
        private readonly OrderLookup $orders,
        private readonly CustomerDirectory $customers,
    ) {}

    public function handle(PaymentFailed $event): void
    {
        $order = $this->orders->find($event->orderId);
        $customer = $order === null ? null : $this->customers->find($order->customerId);

        if ($customer === null) {
            return;
        }

        // The decline reason from the gateway is not shown: it can reveal why the card was refused.
        Mail::to($customer->email)->send(new OrderStatusMail($customer, $event->orderId, 'payment failed', 'We could not charge your card. Please try another payment method.'));
    }
}
