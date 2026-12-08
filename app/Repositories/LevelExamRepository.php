<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Data\ExamGrade;
use App\Data\ExamItemResult;
use App\Data\PullRequestTopic;
use App\Enums\ExamPart;
use App\Enums\Level;
use App\Enums\LevelExamStatus;
use App\Enums\ReviewStatus;
use App\Enums\Track;
use App\Models\LevelExamAttempt;
use App\Models\LevelExamItem;
use App\Models\PullRequest;

final class LevelExamRepository
{
    public function inProgress(): ?LevelExamAttempt
    {
        return LevelExamAttempt::query()->where('status', LevelExamStatus::InProgress)->latest('id')->first();
    }

    /**
     * @param  list<array{part: ExamPart, domain: string, topic: ?string, difficulty: int}>  $items
     */
    public function create(Track $track, Level $level, array $items): LevelExamAttempt
    {
        $attempt = LevelExamAttempt::query()->create(['track' => $track, 'level' => $level, 'status' => LevelExamStatus::InProgress]);

        foreach ($items as $position => $item) {
            $attempt->items()->create([...$item, 'position' => $position + 1]);
        }

        return $attempt;
    }

    /**
     * Every pull request any exam has taken: never used again, and kept away from the usual training.
     *
     * @return list<int>
     */
    public function reservedPullRequestIds(): array
    {
        return LevelExamItem::query()->whereNotNull('pull_request_id')->pluck('pull_request_id')->map(fn (mixed $id): int => (int) $id)->all();
    }

    /**
     * How many earlier cores of the level had each domain.
     *
     * @return array<string, int>
     */
    public function coreCoverage(Track $track, Level $level): array
    {
        return LevelExamItem::query()
            ->where('part', ExamPart::Core)
            ->whereHas('attempt', fn ($query) => $query->where('track', $track->value)->where('level', $level->value))
            ->selectRaw('domain, count(*) as covered')
            ->groupBy('domain')
            ->pluck('covered', 'domain')
            ->map(fn (mixed $covered): int => (int) $covered)
            ->all();
    }

    public function isExamPullRequest(int $pullRequestId): bool
    {
        return LevelExamItem::query()->where('pull_request_id', $pullRequestId)->exists();
    }

    public function attemptOf(int $pullRequestId): ?LevelExamAttempt
    {
        return LevelExamItem::query()->where('pull_request_id', $pullRequestId)->first()?->attempt;
    }

    public function assignPullRequest(LevelExamItem $item, PullRequest $pullRequest): void
    {
        $item->update(['pull_request_id' => $pullRequest->id]);
    }

    public function markGenerationRequested(LevelExamItem $item): void
    {
        $item->update(['generation_requested_at' => now()]);
    }

    /**
     * The results of every item, or null while a pull request is missing or not evaluated yet.
     *
     * @return non-empty-list<ExamItemResult>|null
     */
    public function results(LevelExamAttempt $attempt): ?array
    {
        $results = [];

        foreach ($attempt->items()->with('pullRequest.review')->get() as $item) {
            $review = $item->pullRequest?->review;

            if ($review === null || $review->status !== ReviewStatus::Evaluated || $review->final_score === null) {
                return null;
            }

            $results[] = new ExamItemResult($item->part, new PullRequestTopic($item->pullRequest->domain, $item->pullRequest->topic), (float) $review->final_score, (bool) $review->passed);
        }

        return $results === [] ? null : $results;
    }

    public function finish(LevelExamAttempt $attempt, ExamGrade $grade): void
    {
        $attempt->update([
            'status' => $grade->passed ? LevelExamStatus::Passed : LevelExamStatus::Failed,
            'core_score' => $grade->coreScore,
            'adaptive_score' => $grade->adaptiveScore,
            'total_score' => $grade->totalScore,
            'failed_topics' => array_map(fn (PullRequestTopic $topic): array => ['domain' => $topic->domain, 'topic' => $topic->topic], $grade->failedTopics),
            'finished_at' => now(),
        ]);
    }

    /**
     * The finished attempts of a level, oldest first, for the evolution.
     *
     * @return list<LevelExamAttempt>
     */
    public function finished(Track $track, Level $level): array
    {
        return LevelExamAttempt::query()
            ->where('track', $track->value)
            ->where('level', $level->value)
            ->where('status', '!=', LevelExamStatus::InProgress)
            ->orderBy('finished_at')
            ->orderBy('id')
            ->get()
            ->all();
    }

    /**
     * @return list<LevelExamAttempt>
     */
    public function latest(int $limit): array
    {
        return LevelExamAttempt::query()->latest('id')->limit($limit)->get()->all();
    }
}
