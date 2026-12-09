<?php

declare(strict_types=1);

namespace App\UseCases\Levels;

use App\Data\ExamStatus;
use App\Repositories\LevelExamRepository;
use App\Repositories\TrainingRecordRepository;
use App\Repositories\TrainingSettingsRepository;
use App\Services\Levels\ExamUnlockEvaluator;
use App\UseCases\Profile\FindXpBar;

/**
 * The exam status of my current level, from the reviews since entering it (the exam reviews left out).
 */
final class FindLevelExamStatus
{
    public function __construct(
        private readonly TrainingSettingsRepository $settings,
        private readonly TrainingRecordRepository $trainingRecords,
        private readonly LevelExamRepository $exams,
        private readonly ExamUnlockEvaluator $evaluator,
        private readonly FindXpBar $findXpBar,
    ) {}

    public function execute(): ExamStatus
    {
        $settings = $this->settings->current();
        $level = $settings->currentLevel();
        $records = $this->trainingRecords->ofLevel($settings->track, $level, $settings->level_started_at?->toImmutable());

        return new ExamStatus(
            $this->evaluator->availability($records, $this->exams->reinforcementPending($settings->track, $level), $this->findXpBar->execute()->isFull()),
            $this->evaluator->reviewsMissing($records),
        );
    }
}
