<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Data\ReadingExamGrade;
use App\Data\ReadingExamItemResult;
use App\Enums\ExamPart;
use App\Enums\LevelExamStatus;
use App\Enums\ReadingExerciseType;
use App\Models\ReadingAttempt;
use App\Models\ReadingExamAttempt;
use App\Models\ReadingExamItem;
use App\Models\ReadingExercise;

final class ReadingExamRepository
{
    public function inProgress(): ?ReadingExamAttempt
    {
        return ReadingExamAttempt::query()->where('status', LevelExamStatus::InProgress)->latest('id')->first();
    }

    public function latestFinished(): ?ReadingExamAttempt
    {
        return ReadingExamAttempt::query()->where('status', '!=', LevelExamStatus::InProgress)->latest('finished_at')->latest('id')->first();
    }

    /**
     * @param  list<array{part: ExamPart, construct: string, type: ReadingExerciseType, stage: int}>  $items
     */
    public function create(array $items, bool $early): ReadingExamAttempt
    {
        $attempt = ReadingExamAttempt::query()->create(['status' => LevelExamStatus::InProgress, 'early' => $early]);

        foreach ($items as $position => $item) {
            $attempt->items()->create([...$item, 'position' => $position + 1]);
        }

        return $attempt;
    }

    public function attemptOf(int $exerciseId): ?ReadingExamAttempt
    {
        return ReadingExamItem::query()->where('reading_exercise_id', $exerciseId)->first()?->attempt;
    }

    public function assignExercise(ReadingExamItem $item, ReadingExercise $exercise): void
    {
        $item->update(['reading_exercise_id' => $exercise->id]);
    }

    public function markGenerationRequested(ReadingExamItem $item): void
    {
        $item->update(['generation_requested_at' => now()]);
    }

    /**
     * The result of every item, or null while an exercise is missing or not answered.
     *
     * @return non-empty-list<ReadingExamItemResult>|null
     */
    public function results(ReadingExamAttempt $attempt): ?array
    {
        $results = [];

        foreach ($attempt->items()->with('exercise.attempt')->get() as $item) {
            $isCorrect = $item->exercise?->attempt?->is_correct;

            if ($isCorrect === null) {
                return null;
            }

            $results[] = new ReadingExamItemResult($item->part, $item->construct, (bool) $isCorrect);
        }

        return $results === [] ? null : $results;
    }

    public function finish(ReadingExamAttempt $attempt, ReadingExamGrade $grade): void
    {
        $attempt->update([
            'status' => $grade->passed ? LevelExamStatus::Passed : LevelExamStatus::Failed,
            'total_accuracy' => $grade->totalAccuracy,
            'adaptive_accuracy' => $grade->adaptiveAccuracy,
            'failed_constructs' => $grade->failedConstructs,
            'finished_at' => now(),
        ]);
    }

    /**
     * Whether each answer on the construct since the exam was right, oldest first (exam exercises left out).
     *
     * @return list<bool>
     */
    public function resultsOnConstructSince(string $construct, ReadingExamAttempt $exam): array
    {
        return ReadingAttempt::query()
            ->whereNotNull('is_correct')
            ->where('created_at', '>=', $exam->finished_at)
            ->whereHas('exercise', fn ($query) => $query->where('construct', $construct)->whereDoesntHave('readingExamItem'))
            ->orderBy('id')
            ->pluck('is_correct')
            ->map(fn (mixed $isCorrect): bool => (bool) $isCorrect)
            ->all();
    }

    /**
     * @return list<ReadingExamAttempt>
     */
    public function latest(int $limit): array
    {
        return ReadingExamAttempt::query()->latest('id')->limit($limit)->get()->all();
    }
}
