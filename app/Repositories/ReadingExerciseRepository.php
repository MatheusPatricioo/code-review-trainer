<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Data\ExecutedValue;
use App\Data\ExecutionTrace;
use App\Data\GeneratedReadingExercise;
use App\Data\ReadingAttemptRecord;
use App\Data\ReadingExerciseDraft;
use App\Data\ReadingExerciseSpecification;
use App\Data\ReadingPromotionReport;
use App\Data\ReadingResult;
use App\Data\SampleRun;
use App\Enums\ReadingAttemptStatus;
use App\Enums\ReadingExerciseStatus;
use App\Enums\ReadingExerciseType;
use App\Models\ReadingAttempt;
use App\Models\ReadingExercise;
use App\Models\ReadingLevelPassage;
use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;

final class ReadingExerciseRepository
{
    public function createWithExecutionAnswer(
        ReadingExerciseSpecification $specification,
        ReadingExerciseDraft $draft,
        string $generatedBy,
        ExecutedValue $answer,
        ExecutionTrace $trace,
    ): ReadingExercise {
        return ReadingExercise::query()->create([
            ...$this->draftAttributes($specification, $draft, $generatedBy),
            'expected_answer' => $answer->export,
            'expected_json' => $answer->json === '' ? null : $answer->json,
            'execution_trace' => $trace->toArray(),
            'status' => ReadingExerciseStatus::Ready,
        ]);
    }

    /**
     * @param  list<SampleRun>  $sampleRuns
     */
    public function createWithCheckedDescription(
        ReadingExerciseSpecification $specification,
        ReadingExerciseDraft $draft,
        string $generatedBy,
        array $sampleRuns,
        string $validatedBy,
    ): ReadingExercise {
        return ReadingExercise::query()->create([
            ...$this->draftAttributes($specification, $draft, $generatedBy),
            'reference_description' => $draft->referenceDescription,
            'sample_runs' => array_map(fn (SampleRun $run): array => $run->toArray(), $sampleRuns),
            'validated_by' => $validatedBy,
            'status' => ReadingExerciseStatus::Ready,
        ]);
    }

    /**
     * Kept for analysis, like rejected pull requests. Without a draft, the generator's code is stored as it came.
     */
    public function createRejected(
        ReadingExerciseSpecification $specification,
        GeneratedReadingExercise $generated,
        string $reason,
        ?ReadingExerciseDraft $draft = null,
        ?string $validatedBy = null,
    ): ReadingExercise {
        $attributes = $draft !== null
            ? $this->draftAttributes($specification, $draft, $generated->generatedBy)
            : [
                'type' => $specification->type,
                'construct' => $specification->construct,
                'stage' => $specification->stage,
                'line_count' => count(array_filter(explode("\n", $generated->code), fn (string $line): bool => trim($line) !== '')),
                'function_name' => $generated->subjectName,
                'code' => $generated->code,
                'call_expression' => $generated->callExpression,
                'question' => '',
                'generated_by' => $generated->generatedBy,
            ];

        return ReadingExercise::query()->create([
            ...$attributes,
            'status' => ReadingExerciseStatus::Rejected,
            'rejection_reason' => mb_substr($reason, 0, 2000),
            'validated_by' => $validatedBy,
        ]);
    }

    /**
     * The oldest ready exercise of the stage that I have not answered yet.
     */
    public function findReadyUnanswered(int $stage, ?ReadingExerciseType $type = null, ?string $construct = null): ?ReadingExercise
    {
        return ReadingExercise::query()
            ->where('status', ReadingExerciseStatus::Ready)
            ->where('stage', $stage)
            ->when($type !== null, fn ($query) => $query->where('type', $type))
            ->when($construct !== null, fn ($query) => $query->where('construct', $construct))
            ->whereDoesntHave('attempt')
            ->whereDoesntHave('lessonExercise')
            ->whereDoesntHave('readingExamItem')
            ->oldest('id')
            ->first();
    }

    /**
     * A ready reading exercise for a lesson: never answered, not used by any lesson, whatever its stage,
     * and answered by running the code (an explanation would need a correction in the queue).
     */
    public function findReadyUnansweredForLesson(): ?ReadingExercise
    {
        $executionTypes = array_values(array_filter(ReadingExerciseType::cases(), fn (ReadingExerciseType $type): bool => $type->isAnsweredByExecution()));

        return ReadingExercise::query()
            ->where('status', ReadingExerciseStatus::Ready)
            ->whereIn('type', $executionTypes)
            ->whereDoesntHave('attempt')
            ->whereDoesntHave('lessonExercise')
            ->whereDoesntHave('readingExamItem')
            ->oldest('id')
            ->first();
    }

    /**
     * A ready exercise for the reading exam: never answered, never used by a lesson or an exam, of the construct and stage.
     *
     * @param  list<ReadingExerciseType>  $types
     */
    public function findReadyForExam(string $construct, int $stage, array $types): ?ReadingExercise
    {
        return ReadingExercise::query()
            ->where('status', ReadingExerciseStatus::Ready)
            ->where('construct', $construct)
            ->where('stage', $stage)
            ->whereIn('type', $types)
            ->whereDoesntHave('attempt')
            ->whereDoesntHave('lessonExercise')
            ->whereDoesntHave('readingExamItem')
            ->oldest('id')
            ->first();
    }

    /**
     * Whether each evaluated training attempt was right, oldest first. Warm-ups do not count.
     *
     * @return list<bool>
     */
    public function trainingResults(): array
    {
        return ReadingAttempt::query()
            ->where('is_warm_up', false)
            ->whereNotNull('is_correct')
            ->orderBy('id')
            ->pluck('is_correct')
            ->map(fn (mixed $isCorrect): bool => (bool) $isCorrect)
            ->all();
    }

    /**
     * Evaluated training attempts with what the passing criteria need, oldest first. Warm-ups do not count.
     *
     * @return list<ReadingResult>
     */
    public function promotionResults(): array
    {
        return ReadingAttempt::query()
            ->with('exercise')
            ->where('is_warm_up', false)
            ->whereNotNull('is_correct')
            ->orderBy('id')
            ->get()
            ->map(fn (ReadingAttempt $attempt): ReadingResult => new ReadingResult(
                $attempt->exercise->construct,
                $attempt->exercise->type,
                (bool) $attempt->is_correct,
                $attempt->score,
            ))
            ->all();
    }

    /**
     * Evaluated training attempts (no warm-ups) from $since and before $until (each optional), for the dashboard and the reports.
     *
     * @return list<ReadingAttemptRecord>
     */
    public function attemptRecords(?CarbonImmutable $since, ?CarbonImmutable $until = null): array
    {
        return ReadingAttempt::query()
            ->with('exercise')
            ->where('is_warm_up', false)
            ->whereNotNull('is_correct')
            ->when($since !== null, fn ($query) => $query->where('created_at', '>=', $since))
            ->when($until !== null, fn ($query) => $query->where('created_at', '<', $until))
            ->orderBy('id')
            ->get()
            ->map(fn (ReadingAttempt $attempt): ReadingAttemptRecord => new ReadingAttemptRecord(
                $attempt->exercise->type,
                $attempt->exercise->construct,
                (bool) $attempt->is_correct,
                $attempt->duration_seconds,
            ))
            ->all();
    }

    /**
     * When each reading attempt was answered (warm-ups included), for the training streak.
     *
     * @return list<CarbonImmutable>
     */
    public function attemptMoments(): array
    {
        return ReadingAttempt::query()
            ->pluck('created_at')
            ->map(fn (mixed $moment): CarbonImmutable => CarbonImmutable::parse($moment))
            ->all();
    }

    public function latestPassage(): ?ReadingLevelPassage
    {
        return ReadingLevelPassage::query()->latest('id')->first();
    }

    public function createPassage(ReadingPromotionReport $report): ReadingLevelPassage
    {
        return ReadingLevelPassage::query()->create([
            'attempts_count' => $report->attemptsCount,
            'recent_accuracy' => $report->recentAccuracy,
            'construct_accuracies' => $report->constructAccuracies,
            'explanation_average' => $report->explanationAverage,
        ]);
    }

    public function createShortAnswerAttempt(ReadingExercise $exercise, string $answer, bool $isCorrect, int $durationSeconds, bool $isWarmUp): ReadingAttempt
    {
        return ReadingAttempt::query()->create([
            'reading_exercise_id' => $exercise->id,
            'answer' => $answer,
            'is_correct' => $isCorrect,
            'duration_seconds' => $durationSeconds,
            'is_warm_up' => $isWarmUp,
            'status' => ReadingAttemptStatus::Evaluated,
        ]);
    }

    public function createExplanationAttempt(ReadingExercise $exercise, string $answer, int $durationSeconds, bool $isWarmUp): ReadingAttempt
    {
        return ReadingAttempt::query()->create([
            'reading_exercise_id' => $exercise->id,
            'answer' => $answer,
            'duration_seconds' => $durationSeconds,
            'is_warm_up' => $isWarmUp,
            'status' => ReadingAttemptStatus::Evaluating,
        ]);
    }

    public function markExplanationEvaluated(ReadingAttempt $attempt, float $score, string $feedback, string $evaluatedBy): void
    {
        $attempt->update([
            'score' => $score,
            'is_correct' => $score >= (float) config('reading.explanation_pass_score'),
            'feedback' => $feedback,
            'evaluated_by' => $evaluatedBy,
            'evaluation_error' => null,
            'status' => ReadingAttemptStatus::Evaluated,
        ]);
    }

    public function markEvaluationFailed(ReadingAttempt $attempt, string $error): void
    {
        $attempt->update(['status' => ReadingAttemptStatus::EvaluationFailed, 'evaluation_error' => mb_substr($error, 0, 2000)]);
    }

    /**
     * @return array{answered: int, correct: int}
     */
    public function scoreSummary(): array
    {
        return [
            'answered' => ReadingAttempt::query()->count(),
            'correct' => ReadingAttempt::query()->where('is_correct', true)->count(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function draftAttributes(ReadingExerciseSpecification $specification, ReadingExerciseDraft $draft, string $generatedBy): array
    {
        return [
            'type' => $specification->type,
            'construct' => $specification->construct,
            'stage' => $specification->stage,
            'line_count' => $draft->lineCount,
            'function_name' => $draft->subjectName,
            'code' => $draft->code,
            'call_expression' => $draft->callExpression,
            'question' => $draft->question,
            'question_details' => $draft->details->toArray() ?: null,
            'generated_by' => $generatedBy,
        ];
    }

    /**
     * Rejected before the cutoff and never answered.
     */
    public function deleteRejectedBefore(Carbon $cutoff): int
    {
        return ReadingExercise::query()->where('status', ReadingExerciseStatus::Rejected)->where('updated_at', '<', $cutoff)->whereDoesntHave('attempt')->delete();
    }
}
