<?php

declare(strict_types=1);

namespace Tests\Feature\Orders;

use App\Modules\Inventory\Contracts\StockReserver;
use App\Modules\Inventory\Models\Product;
use App\Modules\Orders\Enums\OrderStatus;
use App\Modules\Orders\Events\OrderCancelled;
use App\Modules\Orders\Models\Order;
use App\Modules\Users\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class CancelOrderTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;

    private Product $product;

    private Order $order;

    protected function setUp(): void
    {
        parent::setUp();

        Event::fake([OrderCancelled::class]);
        $this->customer = User::query()->create(['name' => 'Ana', 'email' => 'ana@example.test', 'password' => 'secret']);
        $this->product = Product::query()->create(['sku' => 'MUG-01', 'name' => 'Mug', 'price_cents' => 4500, 'stock' => 10]);
        $this->order = Order::query()->create([
            'customer_id' => $this->customer->id, 'status' => OrderStatus::Paid, 'currency' => 'BRL',
            'subtotal_cents' => 9000, 'discount_cents' => 0, 'shipping_cents' => 2500, 'total_cents' => 11500,
            'idempotency_key' => '0b9f6a52-1d2e-4c8b-8a7f-3e5d6c7b8a91', 'paid_at' => $this->clock->now(),
        ]);
        $this->app->make(StockReserver::class)->reserve($this->order->id, [$this->product->id => 2]);
    }

    public function test_cancelling_gives_the_stock_back_and_announces_a_refund(): void
    {
        $this->actingAs($this->customer)->postJson("/api/orders/{$this->order->id}/cancel")->assertOk();

        $this->assertSame(10, $this->product->fresh()->stock);
        Event::assertDispatched(OrderCancelled::class, fn (OrderCancelled $event): bool => $event->wasPaid);
    }

    public function test_a_paid_order_cannot_be_cancelled_after_the_window(): void
    {
        $this->clock->travel('25 hours');

        $this->actingAs($this->customer)->postJson("/api/orders/{$this->order->id}/cancel")->assertUnprocessable();
    }

    public function test_a_customer_cannot_cancel_someone_elses_order(): void
    {
        $intruder = User::query()->create(['name' => 'Bruno', 'email' => 'bruno@example.test', 'password' => 'secret']);

        $this->actingAs($intruder)->postJson("/api/orders/{$this->order->id}/cancel")->assertForbidden();
    }
}
