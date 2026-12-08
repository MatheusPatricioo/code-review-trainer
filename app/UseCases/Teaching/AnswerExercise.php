<?php

declare(strict_types=1);

namespace App\UseCases\Teaching;

use App\Events\ExerciseAnswered;
use App\Enums\ExerciseAnswerStatus;
use App\Enums\ExerciseType;
use App\Exceptions\ExerciseNotAnswerableException;
use App\Jobs\EvaluateExerciseAnswerJob;
use App\Models\Exercise;
use App\Repositories\ExerciseRepository;
use App\Services\Teaching\ExerciseAnswerChecker;
use App\UseCases\Reading\AnswerReadingExercise;

/**
 * Sends my answer to a teaching exercise (spec, section 7, item 5). Code: the automatic check first (syntax and
 * tests in the code-runner); only when it passes, the correction in the queue judges whether it solves the problem,
 * creates no other problem and is clean. Concept questions go straight to the correction; reading exercises are
 * answered by the reading mode, as a warm-up.
 */
final class AnswerExercise
{
    public function __construct(
        private readonly ExerciseAnswerChecker $checker,
        private readonly AnswerReadingExercise $answerReadingExercise,
        private readonly ExerciseRepository $exercises,
    ) {}

    public function execute(Exercise $exercise, string $answer): void
    {
        if ($exercise->isOver() || $exercise->answer_status === ExerciseAnswerStatus::Evaluating) {
            throw new ExerciseNotAnswerableException("Exercise {$exercise->id} does not take an answer now.");
        }

        match (true) {
            $exercise->type->isCode() => $this->answerCode($exercise, $answer),
            $exercise->type === ExerciseType::Reading => $this->answerReading($exercise, $answer),
            default => $this->sendToCorrection($exercise, $answer),
        };
    }

    private function answerCode(Exercise $exercise, string $answer): void
    {
        $check = $this->checker->check($exercise, $answer);
        $this->exercises->recordCheckedAttempt($exercise, $answer, $check);

        if ($check->passed()) {
            EvaluateExerciseAnswerJob::dispatch($exercise->id);
        }
    }

    private function sendToCorrection(Exercise $exercise, string $answer): void
    {
        $this->exercises->recordAttemptForCorrection($exercise, $answer);

        EvaluateExerciseAnswerJob::dispatch($exercise->id);
    }

    private function answerReading(Exercise $exercise, string $answer): void
    {
        $attempt = $this->answerReadingExercise->execute($exercise->readingExercise, $answer, durationSeconds: 0, isWarmUp: true);

        $this->exercises->recordEvaluatedAttempt($exercise, $answer, (bool) $attempt->is_correct, $attempt->feedback, 'php');

        ExerciseAnswered::dispatch($exercise->refresh());
    }
}
