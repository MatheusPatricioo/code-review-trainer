<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Events\ReviewEvaluated;
use App\UseCases\Levels\ConcludeLevelExam;

final class ConcludeLevelExamAfterReview
{
    public function __construct(private readonly ConcludeLevelExam $concludeLevelExam) {}

    public function handle(ReviewEvaluated $event): void
    {
        $this->concludeLevelExam->execute($event->review);
    }
}
