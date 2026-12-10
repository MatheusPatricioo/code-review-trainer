<?php

declare(strict_types=1);

namespace App\Modules\Payments\Data;

final readonly class ChargeResult
{
    public function __construct(
        public bool $succeeded,
        public ?string $chargeId,
        public ?string $declineReason,
    ) {}
}
