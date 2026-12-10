<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Shared\DomainException;
use Illuminate\Http\JsonResponse;

/**
 * Registered in bootstrap/app.php: business failures become 422 with a readable message.
 */
final class DomainExceptionRenderer
{
    public function __invoke(DomainException $exception): JsonResponse
    {
        return response()->json(['message' => $exception->getMessage()], 422);
    }
}
