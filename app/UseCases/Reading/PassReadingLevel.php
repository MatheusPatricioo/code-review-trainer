<?php

declare(strict_types=1);

namespace App\UseCases\Reading;

use App\Exceptions\ReadingPromotionNotAllowedException;
use App\Models\ReadingLevelPassage;
use App\Repositories\ReadingExerciseRepository;

/**
 * "Ir para o Dev 1": records the passage only when every criterion is met. Passing again keeps the first record.
 * The level exam and the automatic promotion come with feature 7.
 */
final class PassReadingLevel
{
    public function __construct(
        private readonly EvaluateReadingPromotion $evaluatePromotion,
        private readonly ReadingExerciseRepository $repository,
    ) {}

    public function execute(): ReadingLevelPassage
    {
        $existing = $this->repository->latestPassage();

        if ($existing !== null) {
            return $existing;
        }

        $report = $this->evaluatePromotion->execute();

        if (! $report->allMet()) {
            throw new ReadingPromotionNotAllowedException('The criteria for passing to dev_1 are not met yet.');
        }

        return $this->repository->createPassage($report);
    }
}
