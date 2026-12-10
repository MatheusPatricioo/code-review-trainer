<?php

declare(strict_types=1);

namespace App\Modules\Users\Services;

use App\Modules\Users\Contracts\CustomerDirectory;
use App\Modules\Users\Data\CustomerData;
use App\Modules\Users\Models\Address;
use App\Modules\Users\Models\User;

final class EloquentCustomerDirectory implements CustomerDirectory
{
    public function find(int $customerId): ?CustomerData
    {
        $user = User::query()->find($customerId);

        if ($user === null) {
            return null;
        }

        /** @var Address|null $address */
        $address = $user->addresses()->where('is_default', true)->first();

        return new CustomerData(
            id: $user->id,
            name: $user->name,
            email: $user->email,
            shippingAddress: $address === null ? null : "{$address->street}, {$address->city} - {$address->state}, {$address->postal_code}",
        );
    }
}
