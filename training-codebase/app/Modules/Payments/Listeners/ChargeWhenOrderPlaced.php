<?php

declare(strict_types=1);

namespace App\Modules\Payments\Listeners;

use App\Modules\Orders\Events\OrderPlaced;
use App\Modules\Payments\Jobs\ChargeOrderJob;

final class ChargeWhenOrderPlaced
{
    public function handle(OrderPlaced $event): void
    {
        ChargeOrderJob::dispatch($event->orderId);
    }
}
