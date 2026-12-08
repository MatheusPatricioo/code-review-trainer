<?php

declare(strict_types=1);

namespace App\UseCases\Levels;

use App\Enums\ExamAvailability;
use App\Enums\ExamPart;
use App\Exceptions\LevelExamLockedException;
use App\Models\ReadingExamAttempt;
use App\Repositories\ReadingExamRepository;
use App\Services\Levels\ReadingExamComposer;
use App\Services\Reading\ReadingExerciseSpecificationPicker;
use App\UseCases\Reading\EvaluateReadingPromotion;
use App\UseCases\Reading\FindReadingExerciseForTraining;
use Illuminate\Support\Arr;

/**
 * Starts the reading exam (feature 7 decisions): exercises answered by running the code, on the constructs unlocked
 * by my stage; the core goes through them, the adaptive part takes the weakest. One exam at a time.
 */
final class StartReadingExam
{
    public function __construct(
        private readonly ReadingExamRepository $exams,
        private readonly FindReadingExamStatus $findStatus,
        private readonly FindReadingExerciseForTraining $findExercise,
        private readonly ReadingExerciseSpecificationPicker $specificationPicker,
        private readonly EvaluateReadingPromotion $evaluatePromotion,
        private readonly ReadingExamComposer $composer,
        private readonly FillReadingExam $fillReadingExam,
    ) {}

    public function execute(): ReadingExamAttempt
    {
        $inProgress = $this->exams->inProgress();

        if ($inProgress !== null) {
            return $inProgress;
        }

        $availability = $this->findStatus->execute()->availability;

        if ($availability === ExamAvailability::Locked) {
            throw new LevelExamLockedException('The reading exam is locked until the reinforcement is done.');
        }

        $stage = $this->findExercise->currentStage();
        $types = $this->specificationPicker->executionTypes($stage);
        $plan = $this->composer->compose($this->specificationPicker->unlockedConstructs($stage), $this->evaluatePromotion->execute()->constructAccuracies);

        $items = [];

        foreach ([ExamPart::Core->value => $plan->coreConstructs, ExamPart::Adaptive->value => $plan->adaptiveConstructs] as $part => $constructs) {
            foreach ($constructs as $construct) {
                $items[] = ['part' => ExamPart::from($part), 'construct' => $construct, 'type' => Arr::random($types), 'stage' => $stage];
            }
        }

        $attempt = $this->exams->create($items, early: ! $availability->isUnlocked());
        $this->fillReadingExam->execute($attempt);

        return $attempt;
    }
}
