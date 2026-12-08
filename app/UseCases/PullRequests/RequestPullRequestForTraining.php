<?php

declare(strict_types=1);

namespace App\UseCases\PullRequests;

use App\Contracts\TopicSelector;
use App\Data\PullRequestTarget;
use App\Data\PullRequestTopic;
use App\Jobs\GeneratePullRequestJob;
use App\Models\PullRequest;
use App\Repositories\TrainingSettingsRepository;

/**
 * "Next pull request": reuses a ready one when there is one; otherwise asks the queue to generate one
 * (generated, validated and generated again if rejected) and returns null, so the caller waits.
 * With a topic ("Treinar este tópico"), both the ready pull request and the generated one are about that topic.
 */
final class RequestPullRequestForTraining
{
    public function __construct(
        private readonly FindPullRequestForTraining $findPullRequest,
        private readonly TopicSelector $topicSelector,
        private readonly TrainingSettingsRepository $settings,
    ) {}

    public function execute(?PullRequestTopic $topic = null): ?PullRequest
    {
        $ready = $this->findPullRequest->execute($topic);

        if ($ready !== null) {
            return $ready;
        }

        $criteria = $this->findPullRequest->criteria();

        GeneratePullRequestJob::dispatch(new PullRequestTarget(
            $criteria->track,
            $criteria->level,
            $topic ?? $this->topicSelector->select($criteria->track, $criteria->level, $criteria->domains),
            $criteria->difficulty ?? $this->settings->current()->difficulty,
        ));

        return null;
    }
}
