<?php

declare(strict_types=1);

namespace App\UseCases\PullRequests;

use App\Data\PullRequestCriteria;
use App\Data\PullRequestTopic;
use App\Models\PullRequest;
use App\Repositories\LevelExamRepository;
use App\Repositories\ReviewRepository;
use App\Repositories\TrainingSettingsRepository;
use App\Services\PullRequests\DomainInterleaver;
use App\Services\PullRequests\PullRequestPicker;
use App\Services\PullRequests\WeakAreaDraw;
use App\UseCases\Profile\SaveSkillProfileSnapshot;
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
        private readonly DomainInterleaver $interleaver,
        private readonly WeakAreaDraw $weakAreaDraw,
        private readonly SaveSkillProfileSnapshot $skillProfile,
    ) {}

    public function execute(?PullRequestTopic $topic = null): ?PullRequest
    {
        $criteria = $this->criteria($topic);

        return $this->pick($criteria, $topic === null ? $this->weakAreaDomains($criteria) : []);
    }

    /**
     * @param  list<string>  $weakAreaDomains  favored among the ready pull requests, after the due reviews
     */
    public function pick(PullRequestCriteria $criteria, array $weakAreaDomains): ?PullRequest
    {
        return $this->picker->pick(
            $criteria,
            // A pull request taken by a level exam stays for the exam.
            [...$this->reviewRepository->reviewedPullRequestIds(), ...$this->exams->reservedPullRequestIds()],
            $this->reviewRepository->latestReviewedTopics((int) config('review.recent_pull_requests_to_avoid')),
            $this->findPreferredTopics->execute($criteria->track, $criteria->level),
            $weakAreaDomains,
        );
    }

    /**
     * Deliberate practice (feature 13): the domains of a radar area drawn with more weight for the weaker areas,
     * among the domains the criteria allow. A due review comes first, so there is no draw while one is waiting.
     *
     * @return list<string>
     */
    public function weakAreaDomains(PullRequestCriteria $criteria): array
    {
        if ($this->findPreferredTopics->hasDueReview($criteria->track, $criteria->level)) {
            return [];
        }

        return $this->weakAreaDraw->draw($criteria->domains === [] ? $criteria->track->domains() : $criteria->domains, $this->skillProfile->current());
    }

    /**
     * My current track, level, difficulty and focus domains, from the training settings, without the domain I
     * just reviewed too many times in a row (interleaving, feature 13).
     */
    public function criteria(?PullRequestTopic $topic = null): PullRequestCriteria
    {
        $settings = $this->settings->current();

        // "Treinar este tópico" picks the topic: then neither the difficulty nor the focus domains restrict it.
        if ($topic !== null) {
            return new PullRequestCriteria($settings->track, $settings->currentLevel(), $topic->domain, $topic->topic);
        }

        $domains = $this->interleaver->allowedDomains(
            $settings->focus_domains,
            $settings->track->domains(),
            array_map(fn (PullRequestTopic $recent): string => $recent->domain, $this->reviewRepository->latestReviewedTopics((int) config('review.max_same_domain_in_a_row'))),
        );

        return new PullRequestCriteria($settings->track, $settings->currentLevel(), difficulty: $settings->difficulty, domains: $domains);
    }
}
