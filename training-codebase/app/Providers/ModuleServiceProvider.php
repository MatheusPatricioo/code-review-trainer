<?php

declare(strict_types=1);

namespace App\Providers;

use App\Modules\Inventory\Contracts\StockReserver;
use App\Modules\Inventory\Services\StockService;
use App\Modules\Notifications\Listeners\SendOrderCancelledEmail;
use App\Modules\Notifications\Listeners\SendOrderConfirmationEmail;
use App\Modules\Notifications\Listeners\SendPaymentFailedEmail;
use App\Modules\Orders\Contracts\OrderLookup;
use App\Modules\Orders\Events\OrderCancelled;
use App\Modules\Orders\Events\OrderPlaced;
use App\Modules\Orders\Services\EloquentOrderLookup;
use App\Modules\Payments\Contracts\PaymentGateway;
use App\Modules\Payments\Events\PaymentFailed;
use App\Modules\Payments\Gateways\HttpPaymentGateway;
use App\Modules\Payments\Listeners\ChargeWhenOrderPlaced;
use App\Modules\Payments\Listeners\RefundWhenOrderCancelled;
use App\Modules\Users\Contracts\CustomerDirectory;
use App\Modules\Users\Services\EloquentCustomerDirectory;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

/**
 * Wires the modules together: the contracts each module offers and who listens to whose events.
 */
class ModuleServiceProvider extends ServiceProvider
{
    /** @var array<class-string, class-string> */
    public array $bindings = [
        CustomerDirectory::class => EloquentCustomerDirectory::class,
        StockReserver::class => StockService::class,
        OrderLookup::class => EloquentOrderLookup::class,
        PaymentGateway::class => HttpPaymentGateway::class,
    ];

    public function boot(): void
    {
        Event::listen(OrderPlaced::class, ChargeWhenOrderPlaced::class);
        Event::listen(OrderPlaced::class, SendOrderConfirmationEmail::class);
        Event::listen(OrderCancelled::class, RefundWhenOrderCancelled::class);
        Event::listen(OrderCancelled::class, SendOrderCancelledEmail::class);
        Event::listen(PaymentFailed::class, SendPaymentFailedEmail::class);
    }
}
