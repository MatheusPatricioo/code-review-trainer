<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Data\DashboardFilter;
use App\Data\ExerciseCheckResult;
use App\Data\ExerciseResult;
use App\Data\ExerciseSlot;
use App\Data\GeneratedTeachingExercise;
use App\Enums\ExerciseAnswerStatus;
use App\Enums\ExerciseFormat;
use App\Enums\ExerciseStatus;
use App\Enums\ExerciseType;
use App\Enums\Level;
use App\Models\Exercise;
use App\Models\Lesson;
use App\Models\ReadingExercise;
use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;

final class ExerciseRepository
{
    public function readyAt(Lesson $lesson, int $round, int $position): ?Exercise
    {
        return $lesson->exercises()
            ->where('round', $round)
            ->where('position', $position)
            ->where('status', ExerciseStatus::Ready)
            ->first();
    }

    /**
     * The ready exercises of the current round, in order.
     *
     * @return list<Exercise>
     */
    public function readyForRound(Lesson $lesson): array
    {
        return $lesson->exercises()
            ->where('round', $lesson->round)
            ->where('status', ExerciseStatus::Ready)
            ->get()
            ->all();
    }

    /**
     * One exercise at a time: the first of the round that is not over. Null while it is not ready or when all are over.
     */
    public function current(Lesson $lesson): ?Exercise
    {
        $exercises = $this->readyForRound($lesson);

        for ($position = 1; $position <= (int) config('teaching.exercises_per_round'); $position++) {
            $exercise = $this->findAtPosition($exercises, $position);

            if ($exercise === null || ! $exercise->isOver()) {
                return $exercise;
            }
        }

        return null;
    }

    /**
     * The results of a round, in order, once every exercise of it is over; null while the round is still going on.
     *
     * @return list<ExerciseResult>|null
     */
    public function finishedRoundResults(Lesson $lesson, int $round): ?array
    {
        $exercises = $lesson->exercises()->where('round', $round)->where('status', ExerciseStatus::Ready)->get();

        if ($exercises->count() < (int) config('teaching.exercises_per_round') || $exercises->contains(fn (Exercise $exercise): bool => ! $exercise->isOver())) {
            return null;
        }

        return $exercises->map(fn (Exercise $exercise): ExerciseResult => $this->resultOf($exercise, $lesson))->all();
    }

    /**
     * The exercises of a round that did not count as right, for the next mistake summary.
     *
     * @return list<Exercise>
     */
    public function missedInRound(Lesson $lesson, int $round, callable $countsAsRight): array
    {
        return $lesson->exercises()->where('round', $round)->where('status', ExerciseStatus::Ready)->get()
            ->reject(fn (Exercise $exercise): bool => $countsAsRight($this->resultOf($exercise, $lesson)))
            ->values()
            ->all();
    }

    /**
     * The result of an exercise, with the default format of the level of the lesson (feature 12).
     */
    private function resultOf(Exercise $exercise, Lesson $lesson): ExerciseResult
    {
        return new ExerciseResult(
            (bool) $exercise->is_correct,
            $exercise->attempts,
            $exercise->format,
            $exercise->help_step,
            ExerciseFormat::defaultFor(Level::from($lesson->level)),
        );
    }

    /**
     * Feature 12: finished code exercises shown in a format, most recent first, of the track (and level, and concept
     * when given), for the format of the next one.
     *
     * @param  array{domain: string, topic: string}|null  $concept
     * @return list<Exercise>
     */
    public function finishedWithFormat(string $track, ?string $level, ?array $concept, int $exceptId, int $limit): array
    {
        return Exercise::query()
            ->where('status', ExerciseStatus::Ready)
            ->whereNotNull('format')
            ->whereNotNull('is_correct')
            ->where('id', '!=', $exceptId)
            ->whereHas('lesson', function ($query) use ($track, $level, $concept): void {
                $query->where('track', $track)
                    ->when($level !== null, fn ($lessons) => $lessons->where('level', $level))
                    ->when($concept !== null, fn ($lessons) => $lessons->where('domain', $concept['domain'])->where('topic', $concept['topic']));
            })
            ->latest('updated_at')
            ->latest('id')
            // shortcut: exercises still going on (wrong with attempts left) are dropped in PHP after the query, so it
            // reads 3 times the limit; enough for the few exercises answered at once by one person.
            ->limit($limit * 3)
            ->get()
            ->filter(fn (Exercise $exercise): bool => $exercise->isOver())
            ->take($limit)
            ->values()
            ->all();
    }

    /**
     * Feature 12, for the dashboard: finished code exercises shown in a format, oldest first.
     *
     * @return list<Exercise>
     */
    public function finishedWithFormatFor(DashboardFilter $filter, ?CarbonImmutable $since): array
    {
        return Exercise::query()
            ->where('status', ExerciseStatus::Ready)
            ->whereNotNull('format')
            ->whereNotNull('is_correct')
            ->when($since !== null, fn ($exercises) => $exercises->where('updated_at', '>=', $since))
            ->whereHas('lesson', fn ($lessons) => $lessons->where('track', $filter->track->value)
                ->when($filter->level !== null, fn ($query) => $query->where('level', $filter->level->value))
                ->when($filter->domain !== null, fn ($query) => $query->where('domain', $filter->domain)))
            ->oldest('updated_at')
            ->oldest('id')
            ->get()
            ->filter(fn (Exercise $exercise): bool => $exercise->isOver())
            ->values()
            ->all();
    }

    public function readyCountForRound(Lesson $lesson): int
    {
        return $lesson->exercises()->where('round', $lesson->round)->where('status', ExerciseStatus::Ready)->count();
    }

    public function createReady(Lesson $lesson, GeneratedTeachingExercise $generated, string $validatedBy): Exercise
    {
        return Exercise::query()->create([
            ...$this->attributes($lesson, $generated),
            'status' => ExerciseStatus::Ready,
            'validated_by' => $validatedBy,
        ]);
    }

    public function createRejected(Lesson $lesson, GeneratedTeachingExercise $generated, string $reason, ?string $validatedBy = null): Exercise
    {
        return Exercise::query()->create([
            ...$this->attributes($lesson, $generated),
            'status' => ExerciseStatus::Rejected,
            'rejection_reason' => $reason,
            'validated_by' => $validatedBy,
        ]);
    }

    /**
     * A reading exercise of the reading mode, used as one exercise of the round (its answer was already checked by running it).
     */
    public function createReading(Lesson $lesson, ExerciseSlot $slot, ReadingExercise $readingExercise): Exercise
    {
        return Exercise::query()->create([
            'lesson_id' => $lesson->id,
            'round' => $lesson->round,
            'position' => $slot->position,
            'type' => ExerciseType::Reading,
            'difficulty' => $slot->difficulty,
            'statement' => $readingExercise->question,
            'reading_exercise_id' => $readingExercise->id,
            'status' => ExerciseStatus::Ready,
            'generated_by' => $readingExercise->generated_by,
            'validated_by' => $readingExercise->validated_by,
        ]);
    }

    /**
     * A new attempt with the automatic check already decided: a failed check is a wrong attempt, no LLM needed.
     */
    public function recordCheckedAttempt(Exercise $exercise, string $answer, ExerciseCheckResult $check): void
    {
        $exercise->update([
            'answer' => $answer,
            'attempts' => $exercise->attempts + 1,
            'check_result' => $check->toArray(),
            'is_correct' => $check->passed() ? null : false,
            'feedback' => $check->passed() ? null : $check->message,
            'answer_status' => $check->passed() ? ExerciseAnswerStatus::Evaluating : ExerciseAnswerStatus::Evaluated,
            'evaluated_by' => $check->passed() ? null : 'code-runner',
            'evaluation_error' => null,
        ]);
    }

    /**
     * A new attempt that goes straight to the correction (concept questions).
     */
    public function recordAttemptForCorrection(Exercise $exercise, string $answer): void
    {
        $exercise->update([
            'answer' => $answer,
            'attempts' => $exercise->attempts + 1,
            'check_result' => null,
            'is_correct' => null,
            'feedback' => null,
            'answer_status' => ExerciseAnswerStatus::Evaluating,
            'evaluated_by' => null,
            'evaluation_error' => null,
        ]);
    }

    public function recordEvaluatedAttempt(Exercise $exercise, string $answer, bool $isCorrect, ?string $feedback, string $evaluatedBy): void
    {
        $exercise->update([
            'answer' => $answer,
            'attempts' => $exercise->attempts + 1,
            'is_correct' => $isCorrect,
            'feedback' => $feedback,
            'answer_status' => ExerciseAnswerStatus::Evaluated,
            'evaluated_by' => $evaluatedBy,
        ]);
    }

    public function markEvaluated(Exercise $exercise, bool $isCorrect, string $feedback, string $evaluatedBy): void
    {
        $exercise->update([
            'is_correct' => $isCorrect,
            'feedback' => $feedback,
            'answer_status' => ExerciseAnswerStatus::Evaluated,
            'evaluated_by' => $evaluatedBy,
            'evaluation_error' => null,
        ]);
    }

    public function chooseFormat(Exercise $exercise, ExerciseFormat $format, ?string $reason, bool $offerEasier): void
    {
        $exercise->update(['format' => $format, 'format_reason' => $reason, 'easier_format_offered' => $offerEasier]);
    }

    /**
     * In the repository I write the whole code: the scaffolds come from the solution and never leave the app.
     */
    public function moveToGit(Exercise $exercise, string $branch): void
    {
        $exercise->update(['git_branch' => $branch, 'format' => ExerciseFormat::Free, 'format_reason' => null, 'easier_format_offered' => false]);
    }

    public function openHelpStep(Exercise $exercise, int $step, int $cost): void
    {
        $exercise->update(['help_step' => $step, 'help_xp_spent' => $exercise->help_xp_spent + $cost]);
    }

    public function markEvaluationFailed(Exercise $exercise, string $reason): void
    {
        $exercise->update(['answer_status' => ExerciseAnswerStatus::EvaluationFailed, 'evaluation_error' => $reason]);
    }

    public function markEvaluating(Exercise $exercise): void
    {
        $exercise->update(['answer_status' => ExerciseAnswerStatus::Evaluating, 'evaluation_error' => null]);
    }

    /**
     * @param  list<Exercise>  $exercises
     */
    private function findAtPosition(array $exercises, int $position): ?Exercise
    {
        foreach ($exercises as $exercise) {
            if ($exercise->position === $position) {
                return $exercise;
            }
        }

        return null;
    }

    /**
     * @return array<string, mixed>
     */
    private function attributes(Lesson $lesson, GeneratedTeachingExercise $generated): array
    {
        return [
            'lesson_id' => $lesson->id,
            'round' => $lesson->round,
            'position' => $generated->slot->position,
            'type' => $generated->slot->type,
            'difficulty' => $generated->slot->difficulty,
            'statement' => $generated->statement,
            'starting_code' => $generated->startingCode,
            'hidden_tests' => $generated->hiddenTests,
            'solution' => $generated->solution,
            'fixed_code' => $generated->fixedCode,
            'generated_by' => $generated->generatedBy,
            'parsons_blocks' => $generated->blocks === [] ? null : $generated->blocks,
            'parsons_distractors' => $generated->blocks === [] ? null : $generated->distractorBlocks,
            'hint' => $generated->hint,
            'gap_lines' => $generated->gapLines === [] ? null : $generated->gapLines,
            'skeleton_code' => $generated->skeletonCode,
        ];
    }

    /**
     * Rejected before the cutoff: a rejected exercise is never shown, so it has no answer.
     */
    public function deleteRejectedBefore(Carbon $cutoff): int
    {
        return Exercise::query()->where('status', ExerciseStatus::Rejected)->where('updated_at', '<', $cutoff)->delete();
    }
}
