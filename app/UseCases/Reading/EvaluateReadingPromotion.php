<?php

declare(strict_types=1);

namespace App\UseCases\Reading;

use App\Data\ReadingPromotionReport;
use App\Repositories\ReadingExerciseRepository;
use App\Services\Reading\ReadingPromotionCriteria;

/**
 * Where I stand on the criteria for passing to dev_1, from my training attempts.
 */
final class EvaluateReadingPromotion
{
    public function __construct(
        private readonly ReadingExerciseRepository $repository,
        private readonly ReadingPromotionCriteria $criteria,
    ) {}

    public function execute(): ReadingPromotionReport
    {
        return $this->criteria->evaluate($this->repository->promotionResults());
    }
}
