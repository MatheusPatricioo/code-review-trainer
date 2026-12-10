<?php

declare(strict_types=1);

namespace App\Modules\Payments\Actions;

use App\Modules\Payments\Contracts\PaymentGateway;
use App\Modules\Payments\Enums\PaymentStatus;
use App\Modules\Payments\Models\Payment;
use App\Shared\Clock;

final class RefundOrder
{
    public function __construct(
        private readonly PaymentGateway $gateway,
        private readonly Clock $clock,
    ) {}

    public function execute(int $orderId): void
    {
        $payment = Payment::query()->where('order_id', $orderId)->first();

        // Nothing was charged, or it was already refunded.
        if ($payment === null || $payment->status !== PaymentStatus::Succeeded) {
            return;
        }

        $this->gateway->refund((string) $payment->gateway_charge_id, $payment->amount(), "refund-{$payment->id}");
        $payment->update(['status' => PaymentStatus::Refunded, 'refunded_at' => $this->clock->now()]);
    }
}
