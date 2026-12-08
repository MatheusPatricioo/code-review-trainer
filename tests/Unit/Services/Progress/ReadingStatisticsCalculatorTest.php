<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Progress;

use App\Data\ReadingAttemptRecord;
use App\Enums\ReadingExerciseType;
use App\Services\Progress\ReadingStatisticsCalculator;
use Tests\TestCase;

class ReadingStatisticsCalculatorTest extends TestCase
{
    private ReadingStatisticsCalculator $calculator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->calculator = new ReadingStatisticsCalculator;
    }

    public function test_there_are_no_statistics_without_attempts(): void
    {
        $statistics = $this->calculator->calculate([]);

        $this->assertSame([[], [], null], [$statistics->accuracyByType, $statistics->accuracyByConstruct, $statistics->averageDurationSeconds]);
    }

    public function test_the_accuracy_is_grouped_by_exercise_type(): void
    {
        $statistics = $this->calculator->calculate([
            $this->attempt(ReadingExerciseType::PredictOutput, correct: true),
            $this->attempt(ReadingExerciseType::PredictOutput, correct: false),
            $this->attempt(ReadingExerciseType::WhichBranch, correct: true),
        ]);

        $this->assertSame(['predict_output' => 0.5, 'which_branch' => 1.0], $statistics->accuracyByType);
    }

    public function test_the_accuracy_is_grouped_by_construct(): void
    {
        $statistics = $this->calculator->calculate([
            $this->attempt(construct: 'foreach', correct: true),
            $this->attempt(construct: 'foreach', correct: true),
            $this->attempt(construct: 'foreach', correct: false),
            $this->attempt(construct: 'recursion', correct: false),
        ]);

        $this->assertSame(['foreach' => 0.667, 'recursion' => 0.0], $statistics->accuracyByConstruct);
    }

    public function test_the_average_duration_is_rounded_to_whole_seconds(): void
    {
        $statistics = $this->calculator->calculate([
            $this->attempt(durationSeconds: 40),
            $this->attempt(durationSeconds: 45),
        ]);

        $this->assertSame(43, $statistics->averageDurationSeconds);
    }

    private function attempt(
        ReadingExerciseType $type = ReadingExerciseType::PredictOutput,
        string $construct = 'foreach',
        bool $correct = true,
        int $durationSeconds = 60,
    ): ReadingAttemptRecord {
        return new ReadingAttemptRecord($type, $construct, $correct, $durationSeconds);
    }
}
