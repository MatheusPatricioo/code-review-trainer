<?php

declare(strict_types=1);

namespace App\Modules\Payments\Jobs;

use App\Modules\Payments\Actions\ChargeOrder;
use App\Modules\Payments\Exceptions\GatewayUnavailableException;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

final class ChargeOrderJob implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    /** @var list<int> */
    public array $backoff = [10, 30, 60, 300];

    public function __construct(public readonly int $orderId) {}

    public function uniqueId(): string
    {
        return (string) $this->orderId;
    }

    public function handle(ChargeOrder $chargeOrder): void
    {
        try {
            $chargeOrder->execute($this->orderId);
        } catch (GatewayUnavailableException $exception) {
            // The same idempotency key goes with the retry, so the gateway never charges twice.
            $this->release($this->backoff[$this->attempts() - 1] ?? 300);
        }
    }
}
