<?php

declare(strict_types=1);

namespace App\Modules\Users\Http\Controllers;

use App\Modules\Users\Actions\AddAddress;
use App\Modules\Users\Http\Requests\AddAddressRequest;
use Illuminate\Http\JsonResponse;

final class AddressController
{
    public function store(AddAddressRequest $request, AddAddress $addAddress): JsonResponse
    {
        $address = $addAddress->execute($request->user(), $request->validated());

        return response()->json(['id' => $address->id], 201);
    }
}
