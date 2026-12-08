<?php

declare(strict_types=1);

namespace App\UseCases\Reading;

use App\Exceptions\ReadingExerciseAlreadyAnsweredException;
use App\Jobs\EvaluateReadingExplanationJob;
use App\Models\ReadingAttempt;
use App\Models\ReadingExercise;
use App\Repositories\ReadingExerciseRepository;
use App\Services\Reading\ShortAnswerChecker;

/**
 * Saves my answer. Short answers are checked in PHP right away; explanations go to the local model in the queue.
 */
final class AnswerReadingExercise
{
    public function __construct(
        private readonly ShortAnswerChecker $shortAnswerChecker,
        private readonly ReadingExerciseRepository $repository,
    ) {}

    public function execute(ReadingExercise $exercise, string $answer, int $durationSeconds, bool $isWarmUp): ReadingAttempt
    {
        if ($exercise->isAnswered()) {
            throw ReadingExerciseAlreadyAnsweredException::for($exercise->id);
        }

        if ($exercise->type->isExplanation()) {
            $attempt = $this->repository->createExplanationAttempt($exercise, $answer, $durationSeconds, $isWarmUp);
            EvaluateReadingExplanationJob::dispatch($attempt->id);

            return $attempt;
        }

        $isCorrect = $this->shortAnswerChecker->isCorrect($exercise->type, $exercise->expectedValue(), $answer);

        return $this->repository->createShortAnswerAttempt($exercise, $answer, $isCorrect, $durationSeconds, $isWarmUp);
    }
}
