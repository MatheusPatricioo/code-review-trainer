<?php

declare(strict_types=1);

namespace App\UseCases\Teaching;

use App\Data\PullRequestCriteria;
use App\Data\PullRequestTarget;
use App\Data\PullRequestTopic;
use App\Enums\LessonRoundState;
use App\Enums\Level;
use App\Enums\Track;
use App\Exceptions\LessonStepNotAllowedException;
use App\Jobs\GeneratePullRequestJob;
use App\Models\Lesson;
use App\Models\PullRequest;
use App\Repositories\LessonRepository;
use App\Repositories\LevelExamRepository;
use App\Repositories\ReviewRepository;
use App\Services\PullRequests\PullRequestPicker;

/**
 * The last step of the ramp (spec, section 7, item 6): a new pull request of the same topic and difficulty as the one
 * I failed. Reuses a ready one I have not reviewed; otherwise asks the queue to generate it and returns null.
 */
final class RequestFinalPullRequest
{
    public function __construct(
        private readonly EvaluateLessonRound $evaluateRound,
        private readonly PullRequestPicker $picker,
        private readonly ReviewRepository $reviews,
        private readonly LessonRepository $lessons,
        private readonly LevelExamRepository $exams,
    ) {}

    public function execute(Lesson $lesson): ?PullRequest
    {
        if ($lesson->currentFinalPullRequest() !== null) {
            return $lesson->currentFinalPullRequest();
        }

        if ($this->evaluateRound->execute($lesson) !== LessonRoundState::Mastered) {
            throw new LessonStepNotAllowedException("Lesson {$lesson->id} has not mastered the exercises of round {$lesson->round}.");
        }

        $ready = $this->find($lesson);

        if ($ready !== null) {
            return $ready;
        }

        GeneratePullRequestJob::dispatch(new PullRequestTarget(
            Track::from($lesson->track),
            Level::from($lesson->level),
            new PullRequestTopic($lesson->domain, $lesson->topic),
            $lesson->difficulty,
        ));

        return null;
    }

    /**
     * Looks for a ready pull request of the topic and difficulty and makes it the final one. Used while waiting, too.
     */
    public function find(Lesson $lesson): ?PullRequest
    {
        $pullRequest = $this->picker->pick(
            new PullRequestCriteria(Track::from($lesson->track), Level::from($lesson->level), $lesson->domain, $lesson->topic, $lesson->difficulty),
            [...$this->reviews->reviewedPullRequestIds(), ...$this->exams->reservedPullRequestIds()],
            [],
        );

        if ($pullRequest !== null) {
            $this->lessons->assignFinalPullRequest($lesson, $pullRequest);
        }

        return $pullRequest;
    }
}
