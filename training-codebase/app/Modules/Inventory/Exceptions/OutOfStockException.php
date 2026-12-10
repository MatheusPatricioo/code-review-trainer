<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Exceptions;

use App\Shared\DomainException;

final class OutOfStockException extends DomainException
{
    public static function forProduct(string $sku, int $requested, int $available): self
    {
        return new self("Not enough stock for {$sku}: {$requested} requested, {$available} available.");
    }
}
