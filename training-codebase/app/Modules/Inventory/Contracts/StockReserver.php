<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Contracts;

use App\Modules\Inventory\Data\ProductData;
use App\Modules\Inventory\Exceptions\OutOfStockException;

interface StockReserver
{
    /**
     * Prices and availability of the products, by id. Inactive products are left out.
     *
     * @param  list<int>  $productIds
     * @return array<int, ProductData>
     */
    public function products(array $productIds): array;

    /**
     * Holds the stock of every line, or none of them.
     *
     * @param  array<int, int>  $quantitiesByProduct
     *
     * @throws OutOfStockException
     */
    public function reserve(int $orderId, array $quantitiesByProduct): void;

    /**
     * Gives the stock of the order back. Releasing twice does nothing.
     */
    public function release(int $orderId): void;
}
