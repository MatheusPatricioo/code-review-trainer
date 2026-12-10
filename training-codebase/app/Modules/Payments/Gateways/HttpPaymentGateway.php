<?php

declare(strict_types=1);

namespace App\Modules\Payments\Gateways;

use App\Modules\Payments\Contracts\PaymentGateway;
use App\Modules\Payments\Data\ChargeResult;
use App\Modules\Payments\Exceptions\GatewayUnavailableException;
use App\Shared\Money;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;

final class HttpPaymentGateway implements PaymentGateway
{
    public function charge(Money $amount, string $customerReference, string $idempotencyKey): ChargeResult
    {
        $response = $this->send('/charges', $idempotencyKey, [
            'amount' => $amount->cents,
            'currency' => $amount->currency,
            'customer' => $customerReference,
        ]);

        return $response['status'] === 'succeeded'
            ? new ChargeResult(true, $response['id'], null)
            : new ChargeResult(false, null, $response['decline_reason'] ?? 'declined');
    }

    public function refund(string $chargeId, Money $amount, string $idempotencyKey): void
    {
        $this->send("/charges/{$chargeId}/refunds", $idempotencyKey, ['amount' => $amount->cents]);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function send(string $path, string $idempotencyKey, array $payload): array
    {
        try {
            $response = $this->client()->withHeaders(['Idempotency-Key' => $idempotencyKey])->post($path, $payload);
        } catch (ConnectionException $exception) {
            throw new GatewayUnavailableException('The payment gateway did not answer.', previous: $exception);
        }

        if ($response->serverError()) {
            throw new GatewayUnavailableException("The payment gateway answered {$response->status()}.");
        }

        return $response->throw()->json();
    }

    private function client(): PendingRequest
    {
        return Http::baseUrl((string) config('services.payment_gateway.url'))
            ->withToken((string) config('services.payment_gateway.key'))
            ->timeout((int) config('services.payment_gateway.timeout_seconds'))
            ->acceptJson();
    }
}
