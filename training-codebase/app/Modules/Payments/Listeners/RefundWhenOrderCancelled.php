<?php

declare(strict_types=1);

namespace App\Modules\Payments\Listeners;

use App\Modules\Orders\Events\OrderCancelled;
use App\Modules\Payments\Jobs\RefundOrderJob;

final class RefundWhenOrderCancelled
{
    public function handle(OrderCancelled $event): void
    {
        if ($event->wasPaid) {
            RefundOrderJob::dispatch($event->orderId);
        }
    }
}
