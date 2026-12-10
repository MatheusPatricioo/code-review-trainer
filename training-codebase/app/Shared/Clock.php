<?php

declare(strict_types=1);

namespace App\Shared;

use Carbon\CarbonImmutable;

/**
 * The only source of "now" for actions and services, so tests can freeze time.
 */
class Clock
{
    public function now(): CarbonImmutable
    {
        return CarbonImmutable::now('UTC');
    }
}
