<?php

declare(strict_types=1);

namespace App\Modules\Payments\Models;

use App\Modules\Payments\Enums\PaymentStatus;
use App\Shared\Money;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;

/**
 * One charge of an order at the gateway. An order has at most one payment (unique order_id).
 *
 * @property int $id
 * @property int $order_id
 * @property PaymentStatus $status
 * @property int $amount_cents
 * @property string $currency
 * @property string|null $gateway_charge_id
 * @property string|null $failure_reason
 * @property CarbonImmutable|null $refunded_at
 */
class Payment extends Model
{
    protected $fillable = ['order_id', 'status', 'amount_cents', 'currency', 'gateway_charge_id', 'failure_reason', 'refunded_at'];

    protected function casts(): array
    {
        return [
            'status' => PaymentStatus::class,
            'refunded_at' => 'immutable_datetime',
        ];
    }

    public function amount(): Money
    {
        return Money::ofCents($this->amount_cents, $this->currency);
    }
}
