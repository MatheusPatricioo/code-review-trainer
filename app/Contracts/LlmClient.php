<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Data\LlmRequest;
use App\Data\LlmResponse;

interface LlmClient
{
    public function send(LlmRequest $request): LlmResponse;
}
