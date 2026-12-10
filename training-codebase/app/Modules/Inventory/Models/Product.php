<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Models;

use App\Shared\Money;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $sku
 * @property string $name
 * @property int $price_cents
 * @property string $currency
 * @property int $stock
 * @property bool $active
 */
class Product extends Model
{
    protected $fillable = ['sku', 'name', 'price_cents', 'currency', 'stock', 'active'];

    protected function casts(): array
    {
        return ['active' => 'boolean'];
    }

    public function price(): Money
    {
        return Money::ofCents($this->price_cents, $this->currency);
    }
}
