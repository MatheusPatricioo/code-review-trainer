<?php

declare(strict_types=1);

namespace App\Modules\Payments\Http\Controllers;

use App\Modules\Payments\Actions\HandleGatewayEvent;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

final class PaymentWebhookController
{
    public function __invoke(Request $request, HandleGatewayEvent $handleEvent): Response
    {
        $expected = hash_hmac('sha256', $request->getContent(), (string) config('services.payment_gateway.webhook_secret'));

        if (! hash_equals($expected, (string) $request->header('X-Gateway-Signature'))) {
            return response()->noContent(401);
        }

        $handleEvent->execute($request->validate([
            'type' => ['required', 'string'],
            'charge_id' => ['required', 'string'],
        ]));

        return response()->noContent();
    }
}
