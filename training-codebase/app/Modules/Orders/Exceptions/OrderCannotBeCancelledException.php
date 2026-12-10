<?php

declare(strict_types=1);

namespace App\Modules\Orders\Exceptions;

use App\Modules\Orders\Enums\OrderStatus;
use App\Shared\DomainException;

final class OrderCannotBeCancelledException extends DomainException
{
    public static function becauseOfStatus(OrderStatus $status): self
    {
        return new self("An order with status {$status->value} cannot be cancelled.");
    }

    public static function becauseTheWindowClosed(int $hours): self
    {
        return new self("Paid orders can only be cancelled within {$hours} hours.");
    }
}
