<?php

declare(strict_types=1);

namespace App\Modules\Orders\Data;

final readonly class PlaceOrderData
{
    /**
     * @param  array<int, int>  $quantitiesByProduct
     */
    public function __construct(
        public int $customerId,
        public array $quantitiesByProduct,
        public ?string $couponCode,
        public string $idempotencyKey,
    ) {}
}
