<?php

declare(strict_types=1);

namespace Tests\Fakes;

use App\Modules\Payments\Contracts\PaymentGateway;
use App\Modules\Payments\Data\ChargeResult;
use App\Shared\Money;

final class FakePaymentGateway implements PaymentGateway
{
    /** @var list<array{amount: Money, idempotency_key: string}> */
    public array $charges = [];

    /** @var list<array{charge_id: string, amount: Money}> */
    public array $refunds = [];

    private ?string $declineReason = null;

    public function declineWith(string $reason): void
    {
        $this->declineReason = $reason;
    }

    public function charge(Money $amount, string $customerReference, string $idempotencyKey): ChargeResult
    {
        $this->charges[] = ['amount' => $amount, 'idempotency_key' => $idempotencyKey];

        return $this->declineReason === null
            ? new ChargeResult(true, 'ch_'.count($this->charges), null)
            : new ChargeResult(false, null, $this->declineReason);
    }

    public function refund(string $chargeId, Money $amount, string $idempotencyKey): void
    {
        $this->refunds[] = ['charge_id' => $chargeId, 'amount' => $amount];
    }
}
