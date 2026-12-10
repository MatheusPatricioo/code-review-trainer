<?php

declare(strict_types=1);

namespace Tests\Feature\Orders;

use App\Modules\Inventory\Models\Product;
use App\Modules\Orders\Events\OrderPlaced;
use App\Modules\Orders\Models\Order;
use App\Modules\Users\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class PlaceOrderTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        Event::fake([OrderPlaced::class]);
        $this->customer = User::query()->create(['name' => 'Ana', 'email' => 'ana@example.test', 'password' => 'secret']);
        $this->product = Product::query()->create(['sku' => 'MUG-01', 'name' => 'Mug', 'price_cents' => 4500, 'stock' => 10]);
    }

    public function test_places_an_order_and_reserves_the_stock(): void
    {
        $this->actingAs($this->customer)->postJson('/api/orders', $this->checkout(quantity: 3))->assertCreated();

        $this->assertSame(7, $this->product->fresh()->stock);
        $this->assertSame(13500 + 2500, Order::query()->sole()->total_cents);
        Event::assertDispatched(OrderPlaced::class);
    }

    public function test_the_same_checkout_sent_twice_creates_one_order(): void
    {
        $checkout = $this->checkout(quantity: 1);

        $this->actingAs($this->customer)->postJson('/api/orders', $checkout);
        $this->actingAs($this->customer)->postJson('/api/orders', $checkout);

        $this->assertSame(1, Order::query()->count());
        $this->assertSame(9, $this->product->fresh()->stock);
    }

    public function test_refuses_more_than_the_stock(): void
    {
        $this->actingAs($this->customer)->postJson('/api/orders', $this->checkout(quantity: 11))->assertUnprocessable();

        $this->assertSame(0, Order::query()->count());
        $this->assertSame(10, $this->product->fresh()->stock);
    }

    /**
     * @return array<string, mixed>
     */
    private function checkout(int $quantity): array
    {
        return [
            'lines' => [['product_id' => $this->product->id, 'quantity' => $quantity]],
            'idempotency_key' => '6f1c1f9e-6b1a-4a57-9a43-2f7d8f0c9b11',
        ];
    }
}
