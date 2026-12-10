<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;

/**
 * Stock held for an order until it ships or is cancelled.
 *
 * @property int $id
 * @property int $order_id
 * @property int $product_id
 * @property int $quantity
 * @property CarbonImmutable|null $released_at
 */
class StockReservation extends Model
{
    protected $fillable = ['order_id', 'product_id', 'quantity', 'released_at'];

    protected function casts(): array
    {
        return ['released_at' => 'immutable_datetime'];
    }
}
