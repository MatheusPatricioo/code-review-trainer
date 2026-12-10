<?php

declare(strict_types=1);

namespace App\Modules\Payments\Actions;

use App\Modules\Orders\Contracts\OrderLookup;
use App\Modules\Payments\Enums\PaymentStatus;
use App\Modules\Payments\Models\Payment;

/**
 * The gateway tells us about charges that settled later (e.g. bank slips). Unknown events are ignored.
 */
final class HandleGatewayEvent
{
    public function __construct(private readonly OrderLookup $orders) {}

    /**
     * @param  array{type: string, charge_id: string}  $event
     */
    public function execute(array $event): void
    {
        if ($event['type'] !== 'charge.succeeded') {
            return;
        }

        $payment = Payment::query()->where('gateway_charge_id', $event['charge_id'])->first();

        if ($payment === null || $payment->status === PaymentStatus::Succeeded) {
            return;
        }

        $payment->update(['status' => PaymentStatus::Succeeded]);
        $this->orders->markPaid($payment->order_id);
    }
}
