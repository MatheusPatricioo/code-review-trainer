<?php

declare(strict_types=1);

namespace App\UseCases\Levels;

use App\Data\ReadingExamStatus;
use App\Enums\ExamAvailability;
use App\Enums\LevelExamStatus;
use App\Repositories\ReadingExamRepository;
use App\Services\Levels\ReadingReinforcementChecker;
use App\UseCases\Reading\EvaluateReadingPromotion;

/**
 * The reading exam unlocks with the criteria of section 4.0 and can be asked for early; a failed exam locks it until
 * every failed construct has its reinforcement done (feature 7 decisions).
 */
final class FindReadingExamStatus
{
    public function __construct(
        private readonly ReadingExamRepository $exams,
        private readonly ReadingReinforcementChecker $reinforcement,
        private readonly EvaluateReadingPromotion $evaluatePromotion,
    ) {}

    public function execute(): ReadingExamStatus
    {
        $pending = $this->pendingConstructs();

        if ($pending !== []) {
            return new ReadingExamStatus(ExamAvailability::Locked, $pending);
        }

        return new ReadingExamStatus(
            $this->evaluatePromotion->execute()->allMet() ? ExamAvailability::Unlocked : ExamAvailability::EarlyRequestOnly,
            [],
        );
    }

    /**
     * @return array<string, int>
     */
    private function pendingConstructs(): array
    {
        $latest = $this->exams->latestFinished();

        if ($latest === null || $latest->status !== LevelExamStatus::Failed) {
            return [];
        }

        $pending = [];

        foreach ($latest->failed_constructs ?? [] as $construct) {
            $results = $this->exams->resultsOnConstructSince($construct, $latest);

            if (! $this->reinforcement->isDone($results)) {
                $pending[$construct] = max(1, $this->reinforcement->correctMissing($results));
            }
        }

        return $pending;
    }
}
