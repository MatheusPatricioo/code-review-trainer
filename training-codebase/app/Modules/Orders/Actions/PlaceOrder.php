<?php

declare(strict_types=1);

namespace App\Modules\Orders\Actions;

use App\Modules\Inventory\Contracts\StockReserver;
use App\Modules\Orders\Data\PlaceOrderData;
use App\Modules\Orders\Enums\OrderStatus;
use App\Modules\Orders\Events\OrderPlaced;
use App\Modules\Orders\Exceptions\UnknownProductException;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Services\OrderTotalsCalculator;
use App\Modules\Users\Contracts\CustomerDirectory;
use Illuminate\Support\Facades\DB;

final class PlaceOrder
{
    public function __construct(
        private readonly StockReserver $stock,
        private readonly CustomerDirectory $customers,
        private readonly OrderTotalsCalculator $totals,
    ) {}

    public function execute(PlaceOrderData $data): Order
    {
        // The same checkout sent twice (double click, retry) gives back the first order.
        $existing = Order::query()->where('idempotency_key', $data->idempotencyKey)->first();

        if ($existing !== null) {
            return $existing;
        }

        $products = $this->stock->products(array_keys($data->quantitiesByProduct));
        $lines = [];

        foreach ($data->quantitiesByProduct as $productId => $quantity) {
            $product = $products[$productId] ?? throw UnknownProductException::withId($productId);
            $lines[] = ['product' => $product, 'price' => $product->price, 'quantity' => $quantity];
        }

        $currency = $lines[0]['price']->currency;
        $totals = $this->totals->calculate($lines, $currency, $data->couponCode);
        $customer = $this->customers->find($data->customerId);

        return DB::transaction(function () use ($data, $lines, $currency, $totals, $customer): Order {
            $order = Order::query()->create([
                'customer_id' => $data->customerId,
                'status' => OrderStatus::AwaitingPayment,
                'currency' => $currency,
                'subtotal_cents' => $totals->subtotal->cents,
                'discount_cents' => $totals->discount->cents,
                'shipping_cents' => $totals->shipping->cents,
                'total_cents' => $totals->total->cents,
                'coupon_code' => $data->couponCode,
                'idempotency_key' => $data->idempotencyKey,
                'shipping_address' => $customer?->shippingAddress,
            ]);

            foreach ($lines as $line) {
                $order->lines()->create([
                    'product_id' => $line['product']->id,
                    'sku' => $line['product']->sku,
                    'name' => $line['product']->name,
                    'unit_price_cents' => $line['price']->cents,
                    'quantity' => $line['quantity'],
                ]);
            }

            $this->stock->reserve($order->id, $data->quantitiesByProduct);

            OrderPlaced::dispatch($order->id);

            return $order;
        });
    }
}
