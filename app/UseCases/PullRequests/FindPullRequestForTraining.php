<?php

declare(strict_types=1);

namespace App\UseCases\PullRequests;

use App\Data\PullRequestCriteria;
use App\Data\PullRequestTopic;
use App\Models\PullRequest;
use App\Repositories\LevelExamRepository;
use App\Repositories\ReviewRepository;
use App\Repositories\TrainingSettingsRepository;
use App\Services\PullRequests\PullRequestPicker;
use App\UseCases\Progress\FindPreferredTopics;

/**
 * Finds a validated pull request I have not reviewed yet, at my current level, preferring a topic I have not seen recently
 * and a due review or weak topic (feature 6). With a topic ("Treinar este tópico"), only that topic.
 */
final class FindPullRequestForTraining
{
    public function __construct(
        private readonly PullRequestPicker $picker,
        private readonly ReviewRepository $reviewRepository,
        private readonly FindPreferredTopics $findPreferredTopics,
        private readonly TrainingSettingsRepository $settings,
        private readonly LevelExamRepository $exams,
    ) {}

    public function execute(?PullRequestTopic $topic = null): ?PullRequest
    {
        $criteria = $this->criteria($topic);

        return $this->picker->pick(
            $criteria,
            // A pull request taken by a level exam stays for the exam.
            [...$this->reviewRepository->reviewedPullRequestIds(), ...$this->exams->reservedPullRequestIds()],
            $this->reviewRepository->latestReviewedTopics((int) config('review.recent_pull_requests_to_avoid')),
            $this->findPreferredTopics->execute($criteria->track, $criteria->level),
        );
    }

    /**
     * My current track, level, difficulty and focus domains, from the training settings.
     */
    public function criteria(?PullRequestTopic $topic = null): PullRequestCriteria
    {
        $settings = $this->settings->current();

        // "Treinar este tópico" picks the topic: then neither the difficulty nor the focus domains restrict it.
        return $topic === null
            ? new PullRequestCriteria($settings->track, $settings->currentLevel(), difficulty: $settings->difficulty, domains: $settings->focus_domains)
            : new PullRequestCriteria($settings->track, $settings->currentLevel(), $topic->domain, $topic->topic);
    }
}
