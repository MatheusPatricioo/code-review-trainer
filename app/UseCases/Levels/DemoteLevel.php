<?php

declare(strict_types=1);

namespace App\UseCases\Levels;

use App\Data\TopicStanding;
use App\Enums\DemotionReason;
use App\Enums\LevelChangeReason;
use App\Models\LevelChange;
use App\Models\Review;
use App\Models\TrainingSettings;
use App\Repositories\LevelChangeRepository;
use App\Repositories\MistakeSummaryRepository;
use App\Repositories\TopicProgressRepository;
use App\Repositories\TrainingSettingsRepository;
use App\Services\Progress\WeakTopicsRanker;
use LogicException;

/**
 * Moves one level down and keeps, for the page, the reason, the topics to reinforce and the consolidated summary
 * (spec, section 8.4). The history stays.
 */
final class DemoteLevel
{
    public function __construct(
        private readonly TrainingSettingsRepository $settings,
        private readonly LevelChangeRepository $levelChanges,
        private readonly TopicProgressRepository $topicProgress,
        private readonly MistakeSummaryRepository $mistakeSummaries,
        private readonly WeakTopicsRanker $weakTopicsRanker,
    ) {}

    public function execute(TrainingSettings $settings, DemotionReason $reason, ?Review $review): LevelChange
    {
        $from = $settings->currentLevel();
        $to = $from->previousWithPullRequests() ?? throw new LogicException("The level {$from->value} has no level below it.");

        $weakTopics = $this->weakTopicsRanker->rank(
            $this->topicProgress->standings($settings->track, $from),
            (int) config('progress.weak_topics.min_reviews'),
            (int) config('progress.weak_topics.limit'),
        );

        $change = $this->levelChanges->create($settings->track, $from, $to, LevelChangeReason::Demotion, [
            'weak_topics' => array_map(fn (TopicStanding $standing): array => [
                'domain' => $standing->domain,
                'topic' => $standing->topic,
                'average_score' => $standing->averageScore,
            ], $weakTopics),
            'consolidated_summary_id' => $this->mistakeSummaries->latestOpenConsolidated()?->id,
        ], $reason, $review);

        $this->settings->changeLevel($settings, $to, (int) config('training.difficulty.after_demotion'));

        return $change;
    }
}
