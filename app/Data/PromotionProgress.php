<?php

declare(strict_types=1);

namespace App\Data;

use App\Enums\PromotionCriterion;
use LogicException;

/**
 * The promotion criteria of the current level, measured over the latest reviews of the window.
 */
final readonly class PromotionProgress
{
    /**
     * @param  list<CriterionProgress>  $criteria
     */
    public function __construct(
        public int $reviewCount,
        public int $window,
        public array $criteria,
    ) {}

    public function criterion(PromotionCriterion $criterion): CriterionProgress
    {
        foreach ($this->criteria as $progress) {
            if ($progress->criterion === $criterion) {
                return $progress;
            }
        }

        throw new LogicException("The promotion criterion {$criterion->value} was not measured.");
    }

    public function allMet(): bool
    {
        return array_filter($this->criteria, fn (CriterionProgress $progress): bool => ! $progress->met) === [];
    }
}
