<?php

declare(strict_types=1);

namespace App\Modules\Orders\Exceptions;

use App\Shared\DomainException;

final class InvalidCouponException extends DomainException
{
    public static function forCode(string $code): self
    {
        return new self("The coupon {$code} does not exist or has expired.");
    }
}
