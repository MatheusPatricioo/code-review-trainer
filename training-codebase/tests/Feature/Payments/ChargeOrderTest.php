<?php

declare(strict_types=1);

namespace Tests\Feature\Payments;

use App\Modules\Orders\Enums\OrderStatus;
use App\Modules\Orders\Models\Order;
use App\Modules\Payments\Actions\ChargeOrder;
use App\Modules\Payments\Enums\PaymentStatus;
use App\Modules\Payments\Events\PaymentFailed;
use App\Modules\Payments\Models\Payment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class ChargeOrderTest extends TestCase
{
    use RefreshDatabase;

    private Order $order;

    protected function setUp(): void
    {
        parent::setUp();

        Event::fake([PaymentFailed::class]);
        $this->order = Order::query()->create([
            'customer_id' => 1, 'status' => OrderStatus::AwaitingPayment, 'currency' => 'BRL',
            'subtotal_cents' => 9000, 'discount_cents' => 0, 'shipping_cents' => 2500, 'total_cents' => 11500,
            'idempotency_key' => '0b9f6a52-1d2e-4c8b-8a7f-3e5d6c7b8a91',
        ]);
    }

    public function test_a_successful_charge_marks_the_order_paid(): void
    {
        $this->app->make(ChargeOrder::class)->execute($this->order->id);

        $this->assertSame(OrderStatus::Paid, $this->order->fresh()->status);
        $this->assertSame(PaymentStatus::Succeeded, Payment::query()->sole()->status);
    }

    public function test_running_twice_charges_once(): void
    {
        $this->app->make(ChargeOrder::class)->execute($this->order->id);
        $this->app->make(ChargeOrder::class)->execute($this->order->id);

        $this->assertCount(1, $this->gateway->charges);
    }

    public function test_a_declined_card_fails_the_payment_and_tells_the_customer(): void
    {
        $this->gateway->declineWith('insufficient_funds');

        $this->app->make(ChargeOrder::class)->execute($this->order->id);

        $this->assertSame(OrderStatus::PaymentFailed, $this->order->fresh()->status);
        Event::assertDispatched(PaymentFailed::class);
    }
}
