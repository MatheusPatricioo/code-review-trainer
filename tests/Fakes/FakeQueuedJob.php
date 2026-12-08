<?php

declare(strict_types=1);

namespace Tests\Fakes;

/**
 * Stands in for a queued job: remembers whether it was sent back to the queue and with which delay.
 */
final class FakeQueuedJob
{
    public ?int $releasedWithDelay = null;

    public function release(int $delay = 0): void
    {
        $this->releasedWithDelay = $delay;
    }
}
