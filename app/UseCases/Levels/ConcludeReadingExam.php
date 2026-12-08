<?php

declare(strict_types=1);

namespace App\UseCases\Levels;

use App\Events\ReadingExamConcluded;
use App\Models\ReadingExercise;
use App\Repositories\ReadingExamRepository;
use App\Repositories\ReadingExerciseRepository;
use App\Services\Levels\ReadingExamGrader;
use App\UseCases\Reading\EvaluateReadingPromotion;

/**
 * After the last exam exercise is answered: grades in PHP; passing records the passage to dev_1.
 */
final class ConcludeReadingExam
{
    public function __construct(
        private readonly ReadingExamRepository $exams,
        private readonly ReadingExerciseRepository $exercises,
        private readonly ReadingExamGrader $grader,
        private readonly EvaluateReadingPromotion $evaluatePromotion,
    ) {}

    public function execute(ReadingExercise $exercise): void
    {
        $attempt = $this->exams->attemptOf($exercise->id);

        if ($attempt === null || $attempt->isFinished()) {
            return;
        }

        $results = $this->exams->results($attempt);

        if ($results === null) {
            return;
        }

        $grade = $this->grader->grade($results);
        $this->exams->finish($attempt, $grade);

        if ($grade->passed && $this->exercises->latestPassage() === null) {
            $this->exercises->createPassage($this->evaluatePromotion->execute());
        }

        ReadingExamConcluded::dispatch($attempt->refresh());
    }
}
