<?php

declare(strict_types=1);

namespace App\Modules\Payments\Actions;

use App\Modules\Orders\Contracts\OrderLookup;
use App\Modules\Orders\Enums\OrderStatus;
use App\Modules\Payments\Contracts\PaymentGateway;
use App\Modules\Payments\Enums\PaymentStatus;
use App\Modules\Payments\Events\PaymentFailed;
use App\Modules\Payments\Models\Payment;
use Illuminate\Support\Facades\DB;

final class ChargeOrder
{
    public function __construct(
        private readonly OrderLookup $orders,
        private readonly PaymentGateway $gateway,
    ) {}

    public function execute(int $orderId): void
    {
        $order = $this->orders->find($orderId);

        // Cancelled before the job ran, or already charged by an earlier run.
        if ($order === null || $order->status !== OrderStatus::AwaitingPayment) {
            return;
        }

        $payment = Payment::query()->firstOrCreate(
            ['order_id' => $order->id],
            ['status' => PaymentStatus::Pending, 'amount_cents' => $order->total->cents, 'currency' => $order->total->currency],
        );

        if ($payment->status !== PaymentStatus::Pending) {
            return;
        }

        $result = $this->gateway->charge($payment->amount(), "customer-{$order->customerId}", $order->idempotencyKey);

        DB::transaction(function () use ($payment, $result, $order): void {
            if ($result->succeeded) {
                $payment->update(['status' => PaymentStatus::Succeeded, 'gateway_charge_id' => $result->chargeId]);
                $this->orders->markPaid($order->id);

                return;
            }

            $payment->update(['status' => PaymentStatus::Failed, 'failure_reason' => $result->declineReason]);
            $this->orders->markPaymentFailed($order->id);
            PaymentFailed::dispatch($order->id, (string) $result->declineReason);
        });
    }
}
