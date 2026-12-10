<?php

declare(strict_types=1);

namespace App\Modules\Orders\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $code
 * @property int $percentage
 * @property CarbonImmutable $expires_at
 */
class Coupon extends Model
{
    protected $fillable = ['code', 'percentage', 'expires_at'];

    protected function casts(): array
    {
        return ['expires_at' => 'immutable_datetime'];
    }
}
