<?php

declare(strict_types=1);

namespace App\Modules\Orders\Exceptions;

use App\Shared\DomainException;

final class UnknownProductException extends DomainException
{
    public static function withId(int $productId): self
    {
        return new self("The product {$productId} does not exist or is no longer sold.");
    }
}
