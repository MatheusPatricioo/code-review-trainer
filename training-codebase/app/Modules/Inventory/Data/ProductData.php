<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Data;

use App\Shared\Money;

final readonly class ProductData
{
    public function __construct(
        public int $id,
        public string $sku,
        public string $name,
        public Money $price,
        public int $available,
    ) {}
}
