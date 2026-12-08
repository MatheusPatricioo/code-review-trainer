<?php

declare(strict_types=1);

namespace App\Data;

use App\Enums\PromotionCriterion;

/**
 * Where I am on one promotion criterion. The value is null without reviews in the level.
 * For the false positive rate, lower is better: the target is a maximum.
 */
final readonly class CriterionProgress
{
    public function __construct(
        public PromotionCriterion $criterion,
        public ?float $value,
        public float $target,
        public bool $met,
    ) {}
}
