<?php

declare(strict_types=1);

namespace App\Data;

/**
 * Which domains the core covers and which weak topics the adaptive part has. Missing adaptive slots get a topic later.
 */
final readonly class ExamPlan
{
    /**
     * @param  list<string>  $coreDomains
     * @param  list<PullRequestTopic>  $adaptiveTopics
     */
    public function __construct(
        public array $coreDomains,
        public array $adaptiveTopics,
        public int $adaptiveSize,
    ) {}

    public function missingAdaptiveCount(): int
    {
        return $this->adaptiveSize - count($this->adaptiveTopics);
    }
}
