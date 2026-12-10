<?php

declare(strict_types=1);

namespace App\Modules\Orders\Models;

use App\Modules\Orders\Enums\OrderStatus;
use App\Shared\Money;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $customer_id
 * @property OrderStatus $status
 * @property string $currency
 * @property int $subtotal_cents
 * @property int $discount_cents
 * @property int $shipping_cents
 * @property int $total_cents
 * @property string|null $coupon_code
 * @property string $idempotency_key
 * @property string|null $shipping_address
 * @property CarbonImmutable|null $paid_at
 * @property CarbonImmutable|null $cancelled_at
 * @property CarbonImmutable $created_at
 */
class Order extends Model
{
    protected $fillable = [
        'customer_id', 'status', 'currency', 'subtotal_cents', 'discount_cents', 'shipping_cents', 'total_cents',
        'coupon_code', 'idempotency_key', 'shipping_address', 'paid_at', 'cancelled_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'paid_at' => 'immutable_datetime',
            'cancelled_at' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
        ];
    }

    public function lines(): HasMany
    {
        return $this->hasMany(OrderLine::class);
    }

    public function total(): Money
    {
        return Money::ofCents($this->total_cents, $this->currency);
    }
}
