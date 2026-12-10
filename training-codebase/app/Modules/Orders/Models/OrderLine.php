<?php

declare(strict_types=1);

namespace App\Modules\Orders\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A product as it was sold: name and price are copied, so later price changes do not touch old orders.
 *
 * @property int $id
 * @property int $order_id
 * @property int $product_id
 * @property string $sku
 * @property string $name
 * @property int $unit_price_cents
 * @property int $quantity
 */
class OrderLine extends Model
{
    protected $fillable = ['order_id', 'product_id', 'sku', 'name', 'unit_price_cents', 'quantity'];
}
