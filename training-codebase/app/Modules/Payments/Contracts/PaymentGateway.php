<?php

declare(strict_types=1);

namespace App\Modules\Payments\Contracts;

use App\Modules\Payments\Data\ChargeResult;
use App\Modules\Payments\Exceptions\GatewayUnavailableException;
use App\Shared\Money;

interface PaymentGateway
{
    /**
     * The gateway answers the same result for the same idempotency key, so a retry never charges twice.
     *
     * @throws GatewayUnavailableException when the gateway cannot be reached; the charge may be retried.
     */
    public function charge(Money $amount, string $customerReference, string $idempotencyKey): ChargeResult;

    /**
     * @throws GatewayUnavailableException
     */
    public function refund(string $chargeId, Money $amount, string $idempotencyKey): void;
}
