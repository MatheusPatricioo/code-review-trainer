<?php

declare(strict_types=1);

namespace App\UseCases\Levels;

use App\Models\Review;
use App\Repositories\LevelExamRepository;
use App\Repositories\TrainingSettingsRepository;
use App\Services\Levels\LevelExamGrader;

/**
 * After the last exam review is evaluated: grades the exam in PHP and, in the recommended mode, passing promotes
 * (feature 7 decisions). In the manual mode nothing changes by itself: the result page offers the promotion.
 */
final class ConcludeLevelExam
{
    public function __construct(
        private readonly LevelExamRepository $exams,
        private readonly TrainingSettingsRepository $settings,
        private readonly LevelExamGrader $grader,
        private readonly PromoteLevel $promoteLevel,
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

        if ($grade->passed && $settings->isRecommended() && $this->promoteLevel->canPromoteWith($attempt)) {
            $this->promoteLevel->execute($attempt);
        }
    }
}
