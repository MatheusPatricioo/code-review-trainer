<?php

declare(strict_types=1);

namespace Tests\Feature\Reading;

use App\Enums\ReadingAttemptStatus;
use App\Enums\ReadingExerciseType;
use App\Exceptions\ReadingExerciseAlreadyAnsweredException;
use App\Jobs\EvaluateReadingExplanationJob;
use App\UseCases\Reading\AnswerReadingExercise;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\Support\ReadingExamples;
use Tests\TestCase;

class AnswerReadingExerciseTest extends TestCase
{
    use RefreshDatabase;

    private AnswerReadingExercise $answer;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
        $this->answer = $this->app->make(AnswerReadingExercise::class);
    }

    public function test_a_right_short_answer_is_evaluated_right_away(): void
    {
        $exercise = ReadingExamples::storedExercise(['expected_answer' => '6', 'expected_json' => '6']);

        $attempt = $this->answer->execute($exercise, '6', durationSeconds: 42, isWarmUp: false);

        $this->assertSame(ReadingAttemptStatus::Evaluated, $attempt->status);
        $this->assertTrue($attempt->is_correct);
        Queue::assertNothingPushed();
    }

    public function test_a_wrong_short_answer_is_marked_wrong(): void
    {
        $exercise = ReadingExamples::storedExercise(['expected_answer' => '6', 'expected_json' => '6']);

        $attempt = $this->answer->execute($exercise, '7', durationSeconds: 42, isWarmUp: false);

        $this->assertFalse($attempt->is_correct);
    }

    public function test_it_keeps_the_time_spent_and_whether_it_was_a_warm_up(): void
    {
        $exercise = ReadingExamples::storedExercise();

        $attempt = $this->answer->execute($exercise, '6', durationSeconds: 42, isWarmUp: true)->fresh();

        $this->assertSame(42, $attempt->duration_seconds);
        $this->assertTrue($attempt->is_warm_up);
    }

    public function test_an_explanation_waits_for_the_local_model(): void
    {
        $exercise = ReadingExamples::storedExercise(['type' => ReadingExerciseType::ExplainFunction, 'expected_answer' => null]);

        $attempt = $this->answer->execute($exercise, 'It adds the numbers.', durationSeconds: 90, isWarmUp: false);

        $this->assertSame(ReadingAttemptStatus::Evaluating, $attempt->status);
        $this->assertNull($attempt->is_correct);
        Queue::assertPushed(EvaluateReadingExplanationJob::class, fn (EvaluateReadingExplanationJob $job): bool => $job->attemptId === $attempt->id);
    }

    public function test_an_exercise_is_answered_only_once(): void
    {
        $exercise = ReadingExamples::storedExercise();
        $this->answer->execute($exercise, '6', durationSeconds: 42, isWarmUp: false);

        $this->expectException(ReadingExerciseAlreadyAnsweredException::class);

        $this->answer->execute($exercise, '7', durationSeconds: 42, isWarmUp: false);
    }
}
