<?php

declare(strict_types=1);

namespace App\UseCases\Reading;

use App\Models\ReadingExercise;
use App\Repositories\ReadingExerciseRepository;
use App\Services\Reading\ReadingAnswerMatcher;

final class AnswerReadingExercise
{
    public function __construct(
        private readonly ReadingAnswerMatcher $answerMatcher,
        private readonly ReadingExerciseRepository $repository,
    ) {}

    public function execute(ReadingExercise $exercise, string $answer): void
    {
        $isCorrect = $this->answerMatcher->matches($answer, $exercise->expectedValue());

        $this->repository->saveAnswer($exercise, $answer, $isCorrect);
    }
}
