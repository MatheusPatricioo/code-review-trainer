<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Data\ActivityEvent;
use App\Data\ConfidenceOutcome;
use App\Enums\ConceptAnswerStatus;
use App\Enums\Level;
use App\Enums\LevelExamStatus;
use App\Enums\PullRequestOrigin;
use App\Enums\ReviewStatus;
use App\Enums\Track;
use App\Models\AuthorSubmission;
use App\Models\ConceptAnswer;
use App\Models\Exercise;
use App\Models\LevelExamAttempt;
use App\Models\ReadingExamAttempt;
use App\Models\Review;
use App\Models\TopicProgress;

/**
 * What I did, by track and level, for the profile counters.
 */
final class ActivityRepository
{
    /**
     * @return list<ActivityEvent>
     */
    public function evaluatedReviews(): array
    {
        return Review::query()
            ->with('pullRequest')
            ->where('status', ReviewStatus::Evaluated)
            ->whereNotNull('final_score')
            ->get()
            ->map(fn (Review $review): ActivityEvent => new ActivityEvent($review->pullRequest->track, $review->pullRequest->level, (bool) $review->passed))
            ->values()
            ->all();
    }

    /**
     * Evaluated reviews sent with a declared confidence, for the calibration chart (feature 13).
     *
     * @return list<ConfidenceOutcome>
     */
    public function confidenceOutcomes(): array
    {
        return Review::query()
            ->where('status', ReviewStatus::Evaluated)
            ->whereNotNull('confidence')
            ->get()
            ->map(fn (Review $review): ConfidenceOutcome => new ConfidenceOutcome($review->confidence, (bool) $review->passed))
            ->values()
            ->all();
    }

    /**
     * Evaluated reviews of real bug pull requests where a comment matched a problem of the answer key.
     *
     * @return list<ActivityEvent>
     */
    public function foundRealBugs(): array
    {
        return Review::query()
            ->with('pullRequest')
            ->where('status', ReviewStatus::Evaluated)
            ->whereHas('pullRequest', fn ($pullRequests) => $pullRequests->where('origin', PullRequestOrigin::RealBug))
            ->whereHas('comments', fn ($comments) => $comments->whereNotNull('matched_issue_id'))
            ->get()
            ->map(fn (Review $review): ActivityEvent => new ActivityEvent($review->pullRequest->track, $review->pullRequest->level, true))
            ->values()
            ->all();
    }

    /**
     * Evaluated answers to concept and scenario challenges (AI track): they count as the evaluated items of their level.
     *
     * @return list<ActivityEvent>
     */
    public function evaluatedConceptAnswers(): array
    {
        return ConceptAnswer::query()
            ->with('challenge')
            ->where('status', ConceptAnswerStatus::Evaluated->value)
            ->get()
            ->map(fn (ConceptAnswer $answer): ActivityEvent => new ActivityEvent($answer->challenge->track, $answer->challenge->level, (bool) $answer->passed))
            ->values()
            ->all();
    }

    /**
     * Finished level exams of pull requests, and the reading exams (main track, reading level).
     *
     * @return list<ActivityEvent>
     */
    public function finishedLevelExams(): array
    {
        $finished = [LevelExamStatus::Passed, LevelExamStatus::Failed];

        $pullRequestExams = LevelExamAttempt::query()
            ->whereIn('status', $finished)
            ->get()
            ->map(fn (LevelExamAttempt $attempt): ActivityEvent => new ActivityEvent($attempt->track, $attempt->level, $attempt->status === LevelExamStatus::Passed))
            ->all();

        $readingExams = ReadingExamAttempt::query()
            ->whereIn('status', $finished)
            ->get()
            ->map(fn (ReadingExamAttempt $attempt): ActivityEvent => new ActivityEvent(Track::Main, Level::Reading, $attempt->status === LevelExamStatus::Passed))
            ->all();

        return [...$pullRequestExams, ...$readingExams];
    }

    /**
     * @return list<ActivityEvent>
     */
    public function solvedExercises(): array
    {
        return Exercise::query()
            ->with('lesson')
            ->where('is_correct', true)
            ->get()
            ->map(fn (Exercise $exercise): ActivityEvent => new ActivityEvent(Track::from($exercise->lesson->track), Level::from($exercise->lesson->level)))
            ->values()
            ->all();
    }

    /**
     * Pull requests I opened as the author of an exercise fix (spec 3.2.1), one per exercise.
     *
     * @return list<ActivityEvent>
     */
    public function authorPullRequests(): array
    {
        return AuthorSubmission::query()
            ->with('exercise.lesson')
            ->get()
            ->map(fn (AuthorSubmission $submission): ActivityEvent => new ActivityEvent(Track::from($submission->exercise->lesson->track), Level::from($submission->exercise->lesson->level)))
            ->values()
            ->all();
    }

    /**
     * @return list<ActivityEvent>
     */
    public function masteredTopics(): array
    {
        return TopicProgress::query()
            ->where('mastered', true)
            ->get()
            ->map(fn (TopicProgress $progress): ActivityEvent => new ActivityEvent(Track::from($progress->track), Level::from($progress->level)))
            ->values()
            ->all();
    }
}
