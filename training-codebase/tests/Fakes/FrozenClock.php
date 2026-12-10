<?php

declare(strict_types=1);

namespace Tests\Fakes;

use App\Shared\Clock;
use Carbon\CarbonImmutable;

final class FrozenClock extends Clock
{
    public function __construct(private CarbonImmutable $now) {}

    public function now(): CarbonImmutable
    {
        return $this->now;
    }

    public function travel(string $interval): void
    {
        $this->now = $this->now->add($interval);
    }
}
