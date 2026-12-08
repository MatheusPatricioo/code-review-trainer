<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Events\ReviewEvaluated;
use App\UseCases\Progress\RecordReviewInTopicProgress;

final class UpdateTopicProgress
{
    public function __construct(private readonly RecordReviewInTopicProgress $recordReview) {}

    public function handle(ReviewEvaluated $event): void
    {
        $this->recordReview->execute($event->review);
    }
}
