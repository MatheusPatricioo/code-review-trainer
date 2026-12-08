<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Enums\ReviewAction;
use App\Enums\XpSource;
use App\Events\ReviewEvaluated;
use App\Repositories\LevelExamRepository;
use App\Repositories\TrainingSettingsRepository;
use App\Services\Profile\XpCalculator;
use App\UseCases\Profile\GrantXp;

/**
 * Every evaluated review gains, keeps or loses XP on the bar of my current level (spec, section 8.8).
 * Level exam reviews are left out: the exam has its own bonus, and failing it must not take XP.
 */
final class GrantReviewXp
{
    public function __construct(
        private readonly XpCalculator $calculator,
        private readonly GrantXp $grantXp,
        private readonly TrainingSettingsRepository $settings,
        private readonly LevelExamRepository $exams,
    ) {}

    public function handle(ReviewEvaluated $event): void
    {
        $review = $event->review;
        $pullRequest = $review->pullRequest;

        if ($review->final_score === null || $this->exams->isExamPullRequest($pullRequest->id)) {
            return;
        }

        $cleanApproval = ! $pullRequest->has_issues && $review->action === ReviewAction::ApproveAndMerge && (int) $review->false_positive_count === 0;
        $settings = $this->settings->current();

        $this->grantXp->execute(
            $settings->track,
            $settings->currentLevel(),
            XpSource::Review,
            $review->id,
            $this->calculator->forReview($review->final_score, $pullRequest->difficulty, $cleanApproval),
        );
    }
}
