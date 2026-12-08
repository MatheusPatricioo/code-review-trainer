<?php

declare(strict_types=1);

namespace App\UseCases\Levels;

use App\Data\PullRequestCriteria;
use App\Data\PullRequestTarget;
use App\Data\PullRequestTopic;
use App\Jobs\GeneratePullRequestJob;
use App\Models\LevelExamAttempt;
use App\Models\LevelExamItem;
use App\Repositories\LevelExamRepository;
use App\Repositories\PullRequestRepository;
use App\Repositories\ReviewRepository;
use App\Services\PullRequests\RandomTopicSelector;

/**
 * Gives each empty exam item a ready pull request never reviewed and never used by an exam; when none exists,
 * generates one in the queue (again after the waiting limit, if the generation failed). Called again while waiting.
 */
final class FillLevelExam
{
    public function __construct(
        private readonly LevelExamRepository $exams,
        private readonly PullRequestRepository $pullRequests,
        private readonly ReviewRepository $reviews,
        private readonly RandomTopicSelector $randomTopicSelector,
    ) {}

    public function execute(LevelExamAttempt $attempt): void
    {
        foreach ($attempt->items()->whereNull('pull_request_id')->get() as $item) {
            $pullRequest = $this->pullRequests->readyCandidates(
                new PullRequestCriteria($attempt->track, $attempt->level, $item->domain, $item->topic, $item->difficulty),
                [...$this->reviews->reviewedPullRequestIds(), ...$this->exams->reservedPullRequestIds()],
            )->first();

            if ($pullRequest !== null) {
                $this->exams->assignPullRequest($item, $pullRequest);

                continue;
            }

            if ($this->generationIsPending($item)) {
                continue;
            }

            GeneratePullRequestJob::dispatch(new PullRequestTarget(
                $attempt->track,
                $attempt->level,
                $item->topic === null ? $this->randomTopicSelector->select($attempt->track, $attempt->level, [$item->domain]) : new PullRequestTopic($item->domain, $item->topic),
                $item->difficulty,
            ));
            $this->exams->markGenerationRequested($item);
        }
    }

    private function generationIsPending(LevelExamItem $item): bool
    {
        return $item->generation_requested_at !== null
            && $item->generation_requested_at->gt(now()->subMinutes((int) config('review.on_demand_wait_minutes')));
    }
}
