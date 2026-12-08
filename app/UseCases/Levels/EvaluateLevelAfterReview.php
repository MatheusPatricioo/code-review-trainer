<?php

declare(strict_types=1);

namespace App\UseCases\Levels;

use App\Data\DashboardFilter;
use App\Models\Review;
use App\Repositories\LessonRepository;
use App\Repositories\ReviewRepository;
use App\Repositories\TrainingSettingsRepository;
use App\Services\Levels\LevelEvaluator;

/**
 * Demotion in the recommended mode (spec, section 8.4; feature 7 decisions): when a criterion holds, the difficulty goes
 * to the minimum first; the level only goes down if the criterion still holds after the watch. Only reviews of the current
 * level since entering it count, and after a level change there is a minimum period before the next one.
 */
final class EvaluateLevelAfterReview
{
    public function __construct(
        private readonly TrainingSettingsRepository $settings,
        private readonly ReviewRepository $reviews,
        private readonly LessonRepository $lessons,
        private readonly LevelEvaluator $evaluator,
        private readonly DemoteLevel $demoteLevel,
    ) {}

    public function execute(Review $review): void
    {
        $settings = $this->settings->current();
        $level = $settings->currentLevel();
        $pullRequest = $review->pullRequest;

        if (! $settings->isRecommended() || $pullRequest->track !== $settings->track || $pullRequest->level !== $level) {
            return;
        }

        $records = $this->reviews->evaluatedRecords(new DashboardFilter($settings->track, $level), $settings->level_started_at?->toImmutable(), withExamReviews: false);
        $reason = $this->evaluator->demotionReason($records, $this->lessons->highestOpenRound($settings->track, $level));

        if ($settings->demotion_watch_reason !== null) {
            $this->settings->countDemotionWatchReview($settings);

            if ($settings->demotion_watch_reviews < (int) config('training.demotion.watch_reviews')) {
                return;
            }

            if ($reason !== null && $level->previousWithPullRequests() !== null) {
                $this->demoteLevel->execute($settings, $reason, $review);

                return;
            }

            $this->settings->endDemotionWatch($settings);

            return;
        }

        if ($reason === null || $this->insideMinimumPeriod($settings->level_started_at !== null, count($records))) {
            return;
        }

        $this->settings->startDemotionWatch($settings, $reason, (int) config('training.difficulty.min'));
    }

    private function insideMinimumPeriod(bool $levelHasChanged, int $reviewsInLevel): bool
    {
        return $levelHasChanged && $reviewsInLevel < (int) config('training.min_reviews_between_changes');
    }
}
