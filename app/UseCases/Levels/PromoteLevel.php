<?php

declare(strict_types=1);

namespace App\UseCases\Levels;

use App\Data\DashboardFilter;
use App\Data\DomainPerformance;
use App\Data\PullRequestTopic;
use App\Enums\LevelChangeReason;
use App\Enums\LevelExamStatus;
use App\Models\LevelChange;
use App\Models\LevelExamAttempt;
use App\Repositories\LevelChangeRepository;
use App\Repositories\ReviewRepository;
use App\Repositories\TopicProgressRepository;
use App\Repositories\TrainingSettingsRepository;
use App\Services\Progress\DomainPerformanceCalculator;
use LogicException;

/**
 * Moves one level up (passing the level exam, feature 7) and keeps a summary of what I mastered in the level I left
 * (spec, section 8.4). The new level starts at the lightest difficulty (spec, section 4.3).
 */
final class PromoteLevel
{
    public function __construct(
        private readonly TrainingSettingsRepository $settings,
        private readonly LevelChangeRepository $levelChanges,
        private readonly TopicProgressRepository $topicProgress,
        private readonly ReviewRepository $reviews,
        private readonly DomainPerformanceCalculator $domainPerformance,
    ) {}

    /**
     * A passed exam of my current level, not used for a promotion yet, below the last level.
     */
    public function canPromoteWith(LevelExamAttempt $attempt): bool
    {
        $settings = $this->settings->current();

        return $attempt->status === LevelExamStatus::Passed
            && $attempt->track === $settings->track
            && $attempt->level === $settings->currentLevel()
            && $attempt->level->next() !== null
            && ! $this->levelChanges->existsFor($attempt);
    }

    public function execute(?LevelExamAttempt $attempt = null): LevelChange
    {
        $settings = $this->settings->current();
        $from = $settings->currentLevel();
        $to = $from->next() ?? throw new LogicException("The level {$from->value} is the last one.");

        $records = $this->reviews->evaluatedRecords(new DashboardFilter($settings->track, $from), $settings->level_started_at?->toImmutable(), withExamReviews: false);

        $change = $this->levelChanges->create($settings->track, $from, $to, LevelChangeReason::Promotion, [
            'review_count' => count($records),
            'mastered_topics' => array_map(
                fn (PullRequestTopic $topic): array => ['domain' => $topic->domain, 'topic' => $topic->topic],
                $this->topicProgress->masteredTopics($settings->track, $from),
            ),
            'domains' => array_map(fn (DomainPerformance $performance): array => [
                'domain' => $performance->domain,
                'review_count' => $performance->reviewCount,
                'average_score' => $performance->averageScore,
            ], $this->domainPerformance->calculate($records)),
        ], levelExamAttempt: $attempt);

        $this->settings->changeLevel($settings, $to, (int) config('training.difficulty.after_promotion'));

        return $change;
    }
}
