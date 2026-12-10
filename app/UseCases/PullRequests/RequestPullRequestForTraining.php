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
        $criteria = $this->findPullRequest->criteria($topic);
        // One draw for both: the generated pull request goes to the same radar area the search favored.
        $weakAreaDomains = $topic === null ? $this->findPullRequest->weakAreaDomains($criteria) : [];
        $ready = $this->findPullRequest->pick($criteria, $weakAreaDomains);

        if ($ready !== null) {
            return $ready;
        }

        GeneratePullRequestJob::dispatch(new PullRequestTarget(
            $criteria->track,
            $criteria->level,
            $topic ?? $this->topicSelector->select($criteria->track, $criteria->level, $weakAreaDomains === [] ? $criteria->domains : $weakAreaDomains),
            $criteria->difficulty ?? $this->settings->current()->difficulty,
        ));

        return null;
    }
}
