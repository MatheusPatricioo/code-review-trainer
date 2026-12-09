<?php

declare(strict_types=1);

namespace App\UseCases\Levels;

use App\Data\PullRequestTopic;
use App\Data\TopicStanding;
use App\Enums\ExamAvailability;
use App\Enums\ExamPart;
use App\Enums\Level;
use App\Enums\Track;
use App\Exceptions\LevelExamLockedException;
use App\Models\LevelExamAttempt;
use App\Repositories\LevelExamRepository;
use App\Repositories\MistakeSummaryRepository;
use App\Repositories\TopicProgressRepository;
use App\Repositories\TrainingSettingsRepository;
use App\Services\Levels\LevelExamComposer;
use App\Services\Progress\WeakTopicsRanker;
use App\Services\PullRequests\RandomTopicSelector;

/**
 * Starts a level exam of my current level (spec, section 8.3): the core on different domains at the fixed difficulty,
 * the adaptive part on my weakest topics (TopicProgress, then my open mistake summaries) at the current difficulty.
 * Only one exam at a time: starting again opens the one in progress. Before it unlocks, the exam is early; while the
 * reinforcement of a failed exam is pending, it is locked (spec, sections 4.3 and 8.3).
 */
final class StartLevelExam
{
    public function __construct(
        private readonly TrainingSettingsRepository $settings,
        private readonly LevelExamRepository $exams,
        private readonly TopicProgressRepository $topicProgress,
        private readonly MistakeSummaryRepository $mistakeSummaries,
        private readonly WeakTopicsRanker $weakTopicsRanker,
        private readonly LevelExamComposer $composer,
        private readonly RandomTopicSelector $randomTopicSelector,
        private readonly FillLevelExam $fillLevelExam,
        private readonly FindLevelExamStatus $findStatus,
    ) {}

    public function execute(): LevelExamAttempt
    {
        $inProgress = $this->exams->inProgress($this->settings->current()->track);

        if ($inProgress !== null) {
            return $inProgress;
        }

        $availability = $this->findStatus->execute()->availability;

        if ($availability === ExamAvailability::Locked) {
            throw new LevelExamLockedException('The level exam is locked until the reinforcement lessons are mastered.');
        }

        $settings = $this->settings->current();
        $track = $settings->track;
        $level = $settings->currentLevel();

        $plan = $this->composer->compose(
            array_keys(config("domains.{$track->value}")),
            $this->exams->coreCoverage($track, $level),
            $this->weakTopics($track, $level),
        );

        $items = [];

        foreach ($plan->coreDomains as $domain) {
            $items[] = ['part' => ExamPart::Core, 'domain' => $domain, 'topic' => null, 'difficulty' => (int) config('training.exam.core_difficulty')];
        }

        $adaptiveTopics = $plan->adaptiveTopics;

        for ($missing = $plan->missingAdaptiveCount(); $missing > 0; $missing--) {
            $adaptiveTopics[] = $this->randomTopicSelector->select($track, $level);
        }

        foreach ($adaptiveTopics as $topic) {
            $items[] = ['part' => ExamPart::Adaptive, 'domain' => $topic->domain, 'topic' => $topic->topic, 'difficulty' => $settings->difficulty];
        }

        $attempt = $this->exams->create($track, $level, $items, early: ! $availability->isUnlocked());
        $this->fillLevelExam->execute($attempt);

        return $attempt;
    }

    /**
     * @return list<PullRequestTopic>
     */
    private function weakTopics(Track $track, Level $level): array
    {
        $ranked = $this->weakTopicsRanker->rank(
            $this->topicProgress->standings($track, $level),
            (int) config('progress.weak_topics.min_reviews'),
            PHP_INT_MAX,
        );

        return [
            ...array_map(fn (TopicStanding $standing): PullRequestTopic => new PullRequestTopic($standing->domain, $standing->topic), $ranked),
            ...$this->mistakeSummaries->openTopics($track),
        ];
    }
}
