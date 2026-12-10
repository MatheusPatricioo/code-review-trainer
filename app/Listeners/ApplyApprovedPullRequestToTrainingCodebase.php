<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Events\ReviewEvaluated;
use App\UseCases\TrainingCodebase\ApplyPullRequestToTrainingCodebase;

final class ApplyApprovedPullRequestToTrainingCodebase
{
    public function __construct(private readonly ApplyPullRequestToTrainingCodebase $apply) {}

    public function handle(ReviewEvaluated $event): void
    {
        $this->apply->execute($event->review);
    }
}
