<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Services;

use App\Modules\Inventory\Contracts\StockReserver;
use App\Modules\Inventory\Data\ProductData;
use App\Modules\Inventory\Exceptions\OutOfStockException;
use App\Modules\Inventory\Models\Product;
use App\Modules\Inventory\Models\StockReservation;
use App\Shared\Clock;
use Illuminate\Support\Facades\DB;

final class StockService implements StockReserver
{
    public function __construct(private readonly Clock $clock) {}

    public function products(array $productIds): array
    {
        return Product::query()
            ->whereIn('id', $productIds)
            ->where('active', true)
            ->get()
            ->mapWithKeys(fn (Product $product): array => [
                $product->id => new ProductData($product->id, $product->sku, $product->name, $product->price(), $product->stock),
            ])
            ->all();
    }

    public function reserve(int $orderId, array $quantitiesByProduct): void
    {
        DB::transaction(function () use ($orderId, $quantitiesByProduct): void {
            // Locked in id order, so two orders with the same products never wait for each other in a cycle.
            $products = Product::query()
                ->whereIn('id', array_keys($quantitiesByProduct))
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            foreach ($products as $product) {
                $quantity = $quantitiesByProduct[$product->id];

                if ($product->stock < $quantity) {
                    throw OutOfStockException::forProduct($product->sku, $quantity, $product->stock);
                }

                $product->decrement('stock', $quantity);
                StockReservation::query()->create(['order_id' => $orderId, 'product_id' => $product->id, 'quantity' => $quantity]);
            }
        });
    }

    public function release(int $orderId): void
    {
        DB::transaction(function () use ($orderId): void {
            $reservations = StockReservation::query()
                ->where('order_id', $orderId)
                ->whereNull('released_at')
                ->lockForUpdate()
                ->get();

            foreach ($reservations as $reservation) {
                Product::query()->whereKey($reservation->product_id)->increment('stock', $reservation->quantity);
                $reservation->update(['released_at' => $this->clock->now()]);
            }
        });
    }
}
