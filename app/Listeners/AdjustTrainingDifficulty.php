<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Events\ReviewEvaluated;
use App\UseCases\Levels\AdjustDifficultyAfterReview;

final class AdjustTrainingDifficulty
{
    public function __construct(private readonly AdjustDifficultyAfterReview $adjustDifficulty) {}

    public function handle(ReviewEvaluated $event): void
    {
        $this->adjustDifficulty->execute($event->review);
    }
}
