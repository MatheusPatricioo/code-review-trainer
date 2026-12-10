<?php

declare(strict_types=1);

namespace App\Modules\Users\Contracts;

use App\Modules\Users\Data\CustomerData;

/**
 * What other modules may know about a customer.
 */
interface CustomerDirectory
{
    public function find(int $customerId): ?CustomerData;
}
