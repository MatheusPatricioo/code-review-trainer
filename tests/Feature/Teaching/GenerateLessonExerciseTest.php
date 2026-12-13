<?php

declare(strict_types=1);

namespace Tests\Feature\Teaching;

use App\Contracts\CodeRunner;
use App\Contracts\LlmClient;
use App\Enums\ExerciseStatus;
use App\Enums\ExerciseType;
use App\Enums\LlmTask;
use App\Exceptions\InvalidLlmResponseException;
use App\Models\Exercise;
use App\Models\Lesson;
use App\UseCases\Teaching\GenerateLessonExercise;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Fakes\FakeCodeRunner;
use Tests\Fakes\FakeLlmClient;
use Tests\Support\TeachingExamples;
use Tests\TestCase;

class GenerateLessonExerciseTest extends TestCase
{
    use RefreshDatabase;

    private FakeLlmClient $llmClient;

    private FakeCodeRunner $codeRunner;

    private Lesson $lesson;

    protected function setUp(): void
    {
        parent::setUp();

        $this->llmClient = new FakeLlmClient;
        $this->app->instance(LlmClient::class, $this->llmClient);
        $this->codeRunner = new FakeCodeRunner;
        $this->app->instance(CodeRunner::class, $this->codeRunner);

        $this->lesson = TeachingExamples::lesson(TeachingExamples::failedReview());
        TeachingExamples::mistakeSummary($this->lesson);
    }

    public function test_it_asks_the_generator_for_the_type_and_difficulty_of_the_slot(): void
    {
        $this->generatesFixCodeThatChecksOut();

        $this->generate(ExerciseType::FixCode);

        $request = $this->llmClient->receivedRequests()[0];
        $this->assertSame(LlmTask::GenerateTeachingExercise, $request->task);
        $this->assertStringContainsString('Type: fix_code', $request->userPrompt);
        $this->assertStringContainsString('Difficulty: 2 of 5', $request->userPrompt);
        $this->assertStringContainsString('job idempotency', $request->userPrompt);
    }

    public function test_it_sends_the_mistake_summary_to_the_generator(): void
    {
        $this->generatesFixCodeThatChecksOut();

        $this->generate(ExerciseType::FixCode);

        $this->assertStringContainsString('Você aprovou um PR com SQL injection.', $this->llmClient->receivedRequests()[0]->userPrompt);
    }

    public function test_a_code_exercise_runs_the_hidden_tests_against_the_starting_code_and_the_solution(): void
    {
        $this->generatesFixCodeThatChecksOut();

        $this->generate(ExerciseType::FixCode);

        $this->assertSame(
            [TeachingExamples::BUGGY_CODE."\n".TeachingExamples::HIDDEN_TESTS, TeachingExamples::FIXED_CODE."\n".TeachingExamples::HIDDEN_TESTS],
            array_slice($this->codeRunner->receivedPrograms(), 0, 2),
        );
    }

    public function test_a_code_exercise_that_checks_out_is_ready(): void
    {
        $this->generatesFixCodeThatChecksOut();

        $exercise = $this->generate(ExerciseType::FixCode);

        $this->assertSame(ExerciseStatus::Ready, $exercise->status);
        $this->assertSame([1, 3, 2], [$exercise->round, $exercise->position, $exercise->difficulty]);
        $this->assertSame(TeachingExamples::HIDDEN_TESTS, $exercise->hidden_tests);
    }

    public function test_the_ready_exercise_keeps_who_wrote_it_and_who_checked_it(): void
    {
        $this->generatesFixCodeThatChecksOut();

        $exercise = $this->generate(ExerciseType::FixCode);

        $this->assertSame('fake/fake-model', $exercise->generated_by);
        $this->assertStringStartsWith('groq/', $exercise->validated_by);
    }

    public function test_an_exercise_whose_hidden_tests_pass_with_the_starting_code_is_discarded(): void
    {
        $this->llmClient->queueJsonResponse(TeachingExamples::generatorPayload(ExerciseType::FixCode));
        $this->codeRunner->queueOutput('OK (1 test, 1 assertion)');

        $exercise = $this->generate(ExerciseType::FixCode);

        $this->assertSame(ExerciseStatus::Rejected, $exercise->status);
        $this->assertStringContainsString('pass with the starting code', $exercise->rejection_reason);
    }

    public function test_an_exercise_whose_hidden_tests_fail_with_the_solution_is_discarded(): void
    {
        $this->llmClient->queueJsonResponse(TeachingExamples::generatorPayload(ExerciseType::FixCode));
        $this->codeRunner->queueError('FAILURES! Tests: 1, Failures: 1.', 1);
        $this->codeRunner->queueError('FAILURES! Tests: 1, Failures: 1.', 1);

        $exercise = $this->generate(ExerciseType::FixCode);

        $this->assertSame(ExerciseStatus::Rejected, $exercise->status);
        $this->assertStringContainsString('fail with the solution', $exercise->rejection_reason);
    }

    public function test_an_exercise_whose_solution_times_out_is_discarded(): void
    {
        $this->llmClient->queueJsonResponse(TeachingExamples::generatorPayload(ExerciseType::FixCode));
        $this->codeRunner->queueError('FAILURES!', 1);
        $this->codeRunner->queueTimeout();

        $this->assertSame(ExerciseStatus::Rejected, $this->generate(ExerciseType::FixCode)->status);
    }

    public function test_an_exercise_the_validator_does_not_approve_is_discarded(): void
    {
        $this->llmClient->queueJsonResponse(TeachingExamples::generatorPayload(ExerciseType::FixCode));
        $this->codeRunner->queueError('FAILURES!', 1);
        $this->codeRunner->queueOutput('OK (1 test, 1 assertion)');
        $this->codeRunner->queueError('FAILURES!', 1);
        $this->codeRunner->queueError('FAILURES!', 1);
        $this->skeletonChecksOut();
        $this->llmClient->queueJsonResponse(TeachingExamples::validatorApproval(false, 'The statement gives the fix away.'));

        $exercise = $this->generate(ExerciseType::FixCode);

        $this->assertSame(ExerciseStatus::Rejected, $exercise->status);
        $this->assertStringContainsString('The statement gives the fix away.', $exercise->rejection_reason);
    }

    public function test_the_ready_exercise_keeps_its_blocks_false_blocks_and_hint(): void
    {
        $this->generatesFixCodeThatChecksOut();

        $exercise = $this->generate(ExerciseType::FixCode);

        $this->assertSame(TeachingExamples::FIXED_CODE_BLOCKS, $exercise->parsons_blocks);
        $this->assertSame([['code' => '    if (in_array($orderId, $charges, true)) {', 'replaces' => 1]], $exercise->parsons_distractors);
        $this->assertSame('Pense no que acontece quando o mesmo pedido chega duas vezes.', $exercise->hint);
    }

    public function test_a_false_block_runs_in_the_place_of_its_block_against_the_hidden_tests(): void
    {
        $this->generatesFixCodeThatChecksOut();

        $this->generate(ExerciseType::FixCode);

        $this->assertStringContainsString("    if (in_array(\$orderId, \$charges, true)) {\n        \$charges[] = \$orderId;", $this->codeRunner->receivedPrograms()[2]);
        $this->assertStringEndsWith(TeachingExamples::HIDDEN_TESTS, $this->codeRunner->receivedPrograms()[2]);
    }

    public function test_a_false_block_that_passes_the_hidden_tests_is_discarded(): void
    {
        $this->llmClient->queueJsonResponse(TeachingExamples::generatorPayload(ExerciseType::FixCode));
        $this->codeRunner->queueError('FAILURES!', 1);
        $this->codeRunner->queueOutput('OK (1 test, 1 assertion)');
        $this->codeRunner->queueOutput('OK (1 test, 1 assertion)');

        $exercise = $this->generate(ExerciseType::FixCode);

        $this->assertSame(ExerciseStatus::Rejected, $exercise->status);
        $this->assertStringContainsString('false block 1 is not wrong', $exercise->rejection_reason);
    }

    public function test_blocks_that_do_not_rebuild_the_solution_are_discarded(): void
    {
        $payload = TeachingExamples::generatorPayload(ExerciseType::FixCode);
        $payload['blocks'] = array_slice(TeachingExamples::FIXED_CODE_BLOCKS, 1);
        $this->llmClient->queueJsonResponse($payload);
        $this->codeRunner->queueError('FAILURES!', 1);
        $this->codeRunner->queueOutput('OK (1 test, 1 assertion)');

        $exercise = $this->generate(ExerciseType::FixCode);

        $this->assertSame(ExerciseStatus::Rejected, $exercise->status);
        $this->assertStringContainsString('do not rebuild the solution', $exercise->rejection_reason);
    }

    public function test_a_false_test_that_still_catches_the_bug_is_discarded(): void
    {
        $this->llmClient->queueJsonResponse(TeachingExamples::generatorPayload(ExerciseType::WriteTest));
        $this->codeRunner->queueError('FAILURES!', 1);
        $this->codeRunner->queueOutput('OK (1 test, 1 assertion)');
        $this->codeRunner->queueError('FAILURES!', 1);
        $this->codeRunner->queueOutput('OK (1 test, 1 assertion)');

        $exercise = $this->generate(ExerciseType::WriteTest);

        $this->assertSame(ExerciseStatus::Rejected, $exercise->status);
        $this->assertStringContainsString('false block 1 is not wrong', $exercise->rejection_reason);
    }

    public function test_a_code_exercise_without_blocks_is_an_invalid_answer(): void
    {
        $payload = TeachingExamples::generatorPayload(ExerciseType::FixCode);
        unset($payload['blocks']);
        $this->llmClient->queueJsonResponse($payload);
        $this->llmClient->queueJsonResponse($payload);

        $this->expectException(InvalidLlmResponseException::class);

        $this->generate(ExerciseType::FixCode);
    }

    public function test_more_than_two_false_blocks_is_an_invalid_answer(): void
    {
        $payload = TeachingExamples::generatorPayload(ExerciseType::FixCode);
        $payload['distractor_blocks'] = array_fill(0, 3, ['code' => '    x();', 'replaces' => 1]);
        $this->llmClient->queueJsonResponse($payload);
        $this->llmClient->queueJsonResponse($payload);

        $this->expectException(InvalidLlmResponseException::class);

        $this->generate(ExerciseType::FixCode);
    }

    public function test_the_ready_exercise_keeps_its_gap_lines(): void
    {
        $this->generatesFixCodeThatChecksOut();

        $this->assertSame([5], $this->generate(ExerciseType::FixCode)->gap_lines);
    }

    public function test_the_code_without_the_gap_lines_runs_against_the_hidden_tests(): void
    {
        $this->generatesFixCodeThatChecksOut();

        $this->generate(ExerciseType::FixCode);

        $this->assertStringNotContainsString('in_array', $this->codeRunner->receivedPrograms()[3]);
    }

    public function test_gaps_that_do_not_matter_are_discarded(): void
    {
        $this->llmClient->queueJsonResponse(TeachingExamples::generatorPayload(ExerciseType::FixCode));
        $this->codeRunner->queueError('FAILURES!', 1);
        $this->codeRunner->queueOutput('OK (1 test, 1 assertion)');
        $this->codeRunner->queueError('FAILURES!', 1);
        $this->codeRunner->queueOutput('OK (1 test, 1 assertion)');

        $exercise = $this->generate(ExerciseType::FixCode);

        $this->assertSame(ExerciseStatus::Rejected, $exercise->status);
        $this->assertStringContainsString('gap lines do not matter', $exercise->rejection_reason);
    }

    public function test_a_gap_on_a_blank_line_is_discarded(): void
    {
        $payload = TeachingExamples::generatorPayload(ExerciseType::FixCode);
        $payload['gap_lines'] = [2];
        $this->llmClient->queueJsonResponse($payload);
        $this->codeRunner->queueError('FAILURES!', 1);
        $this->codeRunner->queueOutput('OK (1 test, 1 assertion)');
        $this->codeRunner->queueError('FAILURES!', 1);

        $exercise = $this->generate(ExerciseType::FixCode);

        $this->assertSame(ExerciseStatus::Rejected, $exercise->status);
        $this->assertStringContainsString('blank', $exercise->rejection_reason);
    }

    public function test_more_than_three_gap_lines_is_an_invalid_answer(): void
    {
        $payload = TeachingExamples::generatorPayload(ExerciseType::FixCode);
        $payload['gap_lines'] = [3, 4, 5, 6];
        $this->llmClient->queueJsonResponse($payload);
        $this->llmClient->queueJsonResponse($payload);

        $this->expectException(InvalidLlmResponseException::class);

        $this->generate(ExerciseType::FixCode);
    }

    public function test_the_ready_exercise_keeps_its_skeleton(): void
    {
        $this->generatesFixCodeThatChecksOut();

        $this->assertSame(TeachingExamples::FIXED_CODE_SKELETON, $this->generate(ExerciseType::FixCode)->skeleton_code);
    }

    public function test_a_skeleton_that_already_solves_the_exercise_is_discarded(): void
    {
        $this->generatesFixCodeUpToTheSkeleton();
        $this->codeRunner->queueOutput('No syntax errors detected');
        $this->codeRunner->queueOutput('OK (1 test, 1 assertion)');

        $exercise = $this->generate(ExerciseType::FixCode);

        $this->assertSame(ExerciseStatus::Rejected, $exercise->status);
        $this->assertStringContainsString('skeleton already solves', $exercise->rejection_reason);
    }

    public function test_a_skeleton_with_a_syntax_error_is_discarded(): void
    {
        $this->generatesFixCodeUpToTheSkeleton();
        $this->codeRunner->queueError('PHP Parse error: syntax error', 255);

        $exercise = $this->generate(ExerciseType::FixCode);

        $this->assertSame(ExerciseStatus::Rejected, $exercise->status);
        $this->assertStringContainsString('skeleton is not valid PHP', $exercise->rejection_reason);
    }

    public function test_a_code_exercise_without_a_skeleton_is_an_invalid_answer(): void
    {
        $payload = TeachingExamples::generatorPayload(ExerciseType::FixCode);
        unset($payload['skeleton_code']);
        $this->llmClient->queueJsonResponse($payload);
        $this->llmClient->queueJsonResponse($payload);

        $this->expectException(InvalidLlmResponseException::class);

        $this->generate(ExerciseType::FixCode);
    }

    public function test_the_validator_runs_on_the_check_teaching_exercise_task(): void
    {
        $this->generatesFixCodeThatChecksOut();

        $this->generate(ExerciseType::FixCode);

        $this->assertSame(LlmTask::CheckTeachingExercise, $this->llmClient->receivedRequests()[1]->task);
    }

    public function test_the_validator_is_not_asked_when_the_code_check_fails(): void
    {
        $this->llmClient->queueJsonResponse(TeachingExamples::generatorPayload(ExerciseType::FixCode));
        $this->codeRunner->queueOutput('OK (1 test, 1 assertion)');

        $this->generate(ExerciseType::FixCode);

        $this->assertCount(1, $this->llmClient->receivedRequests());
    }

    public function test_writing_a_test_checks_the_reference_test_against_the_buggy_and_the_fixed_code(): void
    {
        $this->generatesWriteTestThatChecksOut();

        $exercise = $this->generate(ExerciseType::WriteTest);

        $this->assertSame(
            [TeachingExamples::BUGGY_CODE."\n".TeachingExamples::HIDDEN_TESTS, TeachingExamples::FIXED_CODE."\n".TeachingExamples::HIDDEN_TESTS],
            array_slice($this->codeRunner->receivedPrograms(), 0, 2),
        );
        $this->assertSame(TeachingExamples::FIXED_CODE, $exercise->fixed_code);
    }

    public function test_a_concept_question_goes_only_to_the_validator(): void
    {
        $this->llmClient->queueJsonResponse(TeachingExamples::generatorPayload(ExerciseType::Concept));
        $this->llmClient->queueJsonResponse(TeachingExamples::validatorApproval());

        $exercise = $this->generate(ExerciseType::Concept);

        $this->assertSame([], $this->codeRunner->receivedPrograms());
        $this->assertSame(ExerciseStatus::Ready, $exercise->status);
        $this->assertNull($exercise->starting_code);
    }

    public function test_a_code_exercise_without_hidden_tests_is_an_invalid_answer(): void
    {
        $payload = TeachingExamples::generatorPayload(ExerciseType::FixCode);
        unset($payload['hidden_tests']);
        $this->llmClient->queueJsonResponse($payload);
        $this->llmClient->queueJsonResponse($payload);

        $this->expectException(InvalidLlmResponseException::class);

        $this->generate(ExerciseType::FixCode);
    }

    public function test_writing_a_test_without_the_fixed_code_is_an_invalid_answer(): void
    {
        $payload = TeachingExamples::generatorPayload(ExerciseType::WriteTest);
        unset($payload['fixed_code']);
        $this->llmClient->queueJsonResponse($payload);
        $this->llmClient->queueJsonResponse($payload);

        $this->expectException(InvalidLlmResponseException::class);

        $this->generate(ExerciseType::WriteTest);
    }

    private function generatesFixCodeThatChecksOut(): void
    {
        $this->llmClient->queueJsonResponse(TeachingExamples::generatorPayload(ExerciseType::FixCode));
        $this->codeRunner->queueError('FAILURES! Tests: 1, Failures: 1.', 1);
        $this->codeRunner->queueOutput('OK (1 test, 1 assertion)');
        $this->codeRunner->queueError('FAILURES! Tests: 1, Failures: 1.', 1);
        // Without the gap lines the code fails: the gaps matter.
        $this->codeRunner->queueError('FAILURES! Tests: 1, Failures: 1.', 1);
        $this->skeletonChecksOut();
        $this->llmClient->queueJsonResponse(TeachingExamples::validatorApproval());
    }

    private function skeletonChecksOut(): void
    {
        $this->codeRunner->queueOutput('No syntax errors detected');
        $this->codeRunner->queueError('FAILURES! Tests: 1, Failures: 1.', 1);
    }

    /**
     * The generator answer and the code-runner results of a fix_code exercise, up to the gaps (the skeleton comes next).
     */
    private function generatesFixCodeUpToTheSkeleton(): void
    {
        $this->llmClient->queueJsonResponse(TeachingExamples::generatorPayload(ExerciseType::FixCode));
        $this->codeRunner->queueError('FAILURES!', 1);
        $this->codeRunner->queueOutput('OK (1 test, 1 assertion)');
        $this->codeRunner->queueError('FAILURES!', 1);
        $this->codeRunner->queueError('FAILURES!', 1);
    }

    private function generatesWriteTestThatChecksOut(): void
    {
        $this->llmClient->queueJsonResponse(TeachingExamples::generatorPayload(ExerciseType::WriteTest));
        $this->codeRunner->queueError('FAILURES!', 1);
        $this->codeRunner->queueOutput('OK (1 test, 1 assertion)');
        // The false test passes with the buggy code: it does not catch the bug.
        $this->codeRunner->queueOutput('OK (1 test, 1 assertion)');
        // Without the gap line the test passes with the buggy code too: the gap matters.
        $this->codeRunner->queueOutput('OK (1 test, 1 assertion)');
        // The skeleton test has valid syntax and, empty, passes with the buggy code: it solves nothing.
        $this->codeRunner->queueOutput('No syntax errors detected');
        $this->codeRunner->queueOutput('OK (1 test, 1 assertion)');
        $this->llmClient->queueJsonResponse(TeachingExamples::validatorApproval());
    }

    private function generate(ExerciseType $type): Exercise
    {
        return $this->app->make(GenerateLessonExercise::class)->execute($this->lesson, TeachingExamples::slot($type));
    }
}
