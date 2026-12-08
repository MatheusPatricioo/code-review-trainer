<?php

declare(strict_types=1);

namespace App\Services\Levels;

use App\Data\ExamPlan;
use App\Data\PullRequestTopic;

/**
 * Composes the level exam (spec, section 8.3; feature 7 decisions): always the same size. The core takes different domains,
 * the least covered by earlier exams first, so every domain of the level shows up across attempts; the adaptive part takes
 * my weakest topics.
 */
final class LevelExamComposer
{
    public function __construct(
        private readonly int $coreSize,
        private readonly int $adaptiveSize,
    ) {}

    /**
     * @param  list<string>  $domains  the domains of the level, in config order
     * @param  array<string, int>  $coreCoverage  how many earlier cores had each domain
     * @param  list<PullRequestTopic>  $weakTopics  weakest first
     */
    public function compose(array $domains, array $coreCoverage, array $weakTopics): ExamPlan
    {
        return new ExamPlan($this->coreDomains($domains, $coreCoverage), $this->adaptiveTopics($weakTopics), $this->adaptiveSize);
    }

    /**
     * @param  list<string>  $domains
     * @param  array<string, int>  $coreCoverage
     * @return list<string>
     */
    private function coreDomains(array $domains, array $coreCoverage): array
    {
        $order = array_flip($domains);
        $sorted = $domains;
        usort($sorted, fn (string $first, string $second): int => [$coreCoverage[$first] ?? 0, $order[$first]]
            <=> [$coreCoverage[$second] ?? 0, $order[$second]]);

        $coreDomains = [];

        while (count($coreDomains) < $this->coreSize && $sorted !== []) {
            $coreDomains = [...$coreDomains, ...array_slice($sorted, 0, $this->coreSize - count($coreDomains))];
        }

        return $coreDomains;
    }

    /**
     * @param  list<PullRequestTopic>  $weakTopics
     * @return list<PullRequestTopic>
     */
    private function adaptiveTopics(array $weakTopics): array
    {
        $unique = [];

        foreach ($weakTopics as $topic) {
            $unique[$topic->domain.'|'.$topic->topic] ??= $topic;
        }

        return array_slice(array_values($unique), 0, $this->adaptiveSize);
    }
}
