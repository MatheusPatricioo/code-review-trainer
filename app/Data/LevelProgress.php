<?php

declare(strict_types=1);

namespace App\Data;

use App\Models\LevelChange;
use App\Models\TrainingSettings;

/**
 * The level part of the dashboard: where I am, each promotion criterion, the exam and the level history.
 */
final readonly class LevelProgress
{
    /**
     * @param  list<LevelChange>  $changes  newest first
     */
    public function __construct(
        public TrainingSettings $settings,
        public PromotionProgress $promotion,
        public ExamStatus $exam,
        public array $changes,
    ) {}
}
