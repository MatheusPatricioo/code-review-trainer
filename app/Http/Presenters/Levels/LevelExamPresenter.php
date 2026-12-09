<?php

declare(strict_types=1);

namespace App\Http\Presenters\Levels;

use App\Data\ExamEvolutionPoint;
use App\Data\ExamStatus;
use App\Enums\ExamAvailability;
use App\Enums\Level;
use App\Enums\LevelExamStatus;
use App\Models\LevelExamAttempt;
use App\Models\LevelExamItem;

/**
 * The props of the level exam pages (spec, section 8.3): the list with the state of the next exam and the attempts, and
 * one attempt with its progress or its grade.
 */
final class LevelExamPresenter
{
    /**
     * @param  list<LevelExamAttempt>  $attempts
     * @return array<string, mixed>
     */
    public function index(Level $level, ?LevelExamAttempt $inProgress, ExamStatus $status, array $attempts): array
    {
        return [
            'level' => $level->label(),
            'size' => (int) config('training.exam.core_size') + (int) config('training.exam.adaptive_size'),
            'exam' => [
                'state' => match (true) {
                    $inProgress !== null => 'in_progress',
                    $status->availability === ExamAvailability::Locked => 'locked',
                    $status->availability === ExamAvailability::UnlockedEarly => 'unlocked_early',
                    $status->availability->isUnlocked() => 'unlocked',
                    default => 'early',
                },
                'reviewsMissing' => $status->reviewsMissing,
                'continueUrl' => $inProgress === null ? null : route('level-exams.show', $inProgress),
                'startUrl' => route('level-exams.store'),
                'reinforcementUrl' => route('pull-requests.store'),
            ],
            'attempts' => array_map(fn (LevelExamAttempt $attempt): array => [
                'id' => $attempt->id,
                'date' => $attempt->created_at->format('d/m/Y'),
                'url' => route('level-exams.show', $attempt),
                'level' => $attempt->level->label(),
                'status' => $attempt->status->value,
                'core' => $this->score($attempt->core_score),
                'total' => $this->score($attempt->total_score),
            ], $attempts),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function show(LevelExamAttempt $attempt, ?ExamEvolutionPoint $evolution, bool $canPromote): array
    {
        $attempt->loadMissing(['items.pullRequest.review', 'levelChange']);
        $answered = $attempt->items->filter(fn (LevelExamItem $item): bool => $item->pullRequest?->review !== null)->count();
        $nextItem = $attempt->items->first(fn (LevelExamItem $item): bool => $item->pullRequest?->review === null);
        $minimums = config('training.exam');

        return [
            'level' => $attempt->level->label(),
            'progress' => $attempt->isFinished() ? null : [
                'answered' => $answered,
                'total' => $attempt->items->count(),
                'nextPullRequestUrl' => $nextItem?->pullRequest === null ? null : route('pull-requests.show', $nextItem->pullRequest),
                // Every pull request reviewed: the last evaluations are still running.
                'waitingForEvaluation' => $nextItem === null,
                'preparing' => $nextItem !== null && $nextItem->pullRequest === null,
            ],
            'result' => ! $attempt->isFinished() ? null : [
                'passed' => $attempt->status === LevelExamStatus::Passed,
                'total' => $this->score($attempt->total_score),
                'minTotal' => $this->score((float) $minimums['min_total']),
                'adaptive' => $this->score($attempt->adaptive_score),
                'minAdaptive' => $this->score((float) $minimums['min_adaptive']),
                'core' => $this->score($attempt->core_score),
                // Null on the first exam of the level: it is the baseline.
                'evolution' => $evolution?->change === null ? null : ($evolution->change >= 0 ? '+' : '').$this->score($evolution->change),
                'isBaseline' => $evolution !== null && $evolution->change === null,
                'failedTopics' => array_map(fn (array $topic): string => "{$topic['domain']} / {$topic['topic']}", $attempt->failed_topics ?? []),
                'levelChangeUrl' => $attempt->levelChange === null ? null : route('level-changes.show', $attempt->levelChange),
                'promoteUrl' => $attempt->levelChange === null && $canPromote ? route('level-exams.promote', $attempt) : null,
            ],
            'items' => $attempt->items->map(fn (LevelExamItem $item): array => [
                'position' => $item->position,
                'part' => $item->part->label(),
                'domain' => $item->domain,
                'score' => $this->score($item->pullRequest?->review?->final_score),
            ])->values()->all(),
            'listUrl' => route('level-exams.index'),
        ];
    }

    private function score(?float $value): string
    {
        return $value === null ? '—' : number_format($value, 1, ',', '.');
    }
}
