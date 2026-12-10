<?php

declare(strict_types=1);

namespace App\Modules\Users\Actions;

use App\Modules\Users\Models\Address;
use App\Modules\Users\Models\User;
use Illuminate\Support\Facades\DB;

final class AddAddress
{
    /**
     * @param  array{street: string, city: string, state: string, postal_code: string, is_default: bool}  $fields
     */
    public function execute(User $user, array $fields): Address
    {
        return DB::transaction(function () use ($user, $fields): Address {
            // Only one default address per customer.
            if ($fields['is_default']) {
                $user->addresses()->update(['is_default' => false]);
            }

            return $user->addresses()->create($fields);
        });
    }
}
