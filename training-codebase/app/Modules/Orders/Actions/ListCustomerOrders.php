<?php

declare(strict_types=1);

namespace App\Modules\Orders\Actions;

use App\Modules\Orders\Models\Order;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

final class ListCustomerOrders
{
    /**
     * @return LengthAwarePaginator<int, Order>
     */
    public function execute(int $customerId): LengthAwarePaginator
    {
        return Order::query()->where('customer_id', $customerId)->latest('id')->paginate(20);
    }
}
