<?php

declare(strict_types=1);

namespace App\UseCases\Levels;

use App\Events\LevelExamConcluded;
use App\Models\LevelExamAttempt;
use App\Models\Review;
use App\Repositories\LessonRepository;
use App\Repositories\LevelExamRepository;
use App\Repositories\TrainingSettingsRepository;
use App\Services\Levels\LevelExamGrader;

/**
 * After the last exam review is evaluated: grades the exam in PHP and, in the recommended mode, passing promotes
 * (feature 7 decisions). In the manual mode nothing changes by itself: the result page offers the promotion.
 * Failing asks for one lesson per failed topic, and the exam stays locked until they are mastered.
 */
final class ConcludeLevelExam
{
    public function __construct(
        private readonly LevelExamRepository $exams,
        private readonly TrainingSettingsRepository $settings,
        private readonly LevelExamGrader $grader,
        private readonly PromoteLevel $promoteLevel,
        private readonly LessonRepository $lessons,
    ) {}

    public function execute(Review $review): void
    {
        $attempt = $this->exams->attemptOf($review->pull_request_id);

        if ($attempt === null || $attempt->isFinished()) {
            return;
        }

        $results = $this->exams->results($attempt);

        if ($results === null) {
            return;
        }

        $grade = $this->grader->grade($results);
        $this->exams->finish($attempt, $grade);

        $settings = $this->settings->current();

        if (! $grade->passed) {
            $this->askForReinforcement($attempt);
        } elseif ($settings->isRecommended() && $this->promoteLevel->canPromoteWith($attempt)) {
            $this->promoteLevel->execute($attempt);
        }

        LevelExamConcluded::dispatch($attempt->refresh());
    }

    /**
     * The mandatory reinforcement (spec, section 8.3): one lesson for each failed topic, through the usual pending lesson flow.
     */
    private function askForReinforcement(LevelExamAttempt $attempt): void
    {
        $reviews = $this->exams->failedReviewPerTopic($attempt);

        foreach ($reviews as $review) {
            $this->lessons->markNeedsLesson($review);
        }

        $this->exams->saveReinforcement($attempt, array_map(fn (Review $review): int => $review->id, $reviews));
    }
}
