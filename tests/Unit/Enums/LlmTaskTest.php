<?php

declare(strict_types=1);

namespace Tests\Unit\Enums;

use App\Enums\LlmTask;
use PHPUnit\Framework\TestCase;

class LlmTaskTest extends TestCase
{
    public function test_extracting_resume_technologies_is_local_only(): void
    {
        $this->assertTrue(LlmTask::ExtractResumeTechnologies->isLocalOnly());
    }

    public function test_generating_a_pull_request_is_not_local_only(): void
    {
        $this->assertFalse(LlmTask::GeneratePullRequest->isLocalOnly());
    }

    public function test_the_blind_review_checks_the_generated_pull_request(): void
    {
        $this->assertSame([LlmTask::GeneratePullRequest], LlmTask::ReviewPullRequestBlind->checkedTasks());
    }

    public function test_the_audit_checks_the_generated_pull_request_and_the_review_evaluation(): void
    {
        $this->assertSame(
            [LlmTask::GeneratePullRequest, LlmTask::JudgeReviewExplanations],
            LlmTask::AuditEvaluation->checkedTasks(),
        );
    }

    public function test_checking_the_function_description_checks_the_generated_reading_exercise(): void
    {
        $this->assertSame([LlmTask::GenerateReadingExercise], LlmTask::CheckFunctionDescription->checkedTasks());
    }

    public function test_checking_a_teaching_exercise_checks_the_generated_teaching_exercise(): void
    {
        $this->assertSame([LlmTask::GenerateTeachingExercise], LlmTask::CheckTeachingExercise->checkedTasks());
    }

    public function test_evaluating_placement_answers_checks_the_generated_placement_questions(): void
    {
        $this->assertSame([LlmTask::GeneratePlacementQuestions], LlmTask::EvaluatePlacementAnswers->checkedTasks());
    }

    public function test_checking_a_concept_challenge_checks_the_generated_challenge(): void
    {
        $this->assertSame([LlmTask::GenerateConceptChallenge], LlmTask::CheckConceptChallenge->checkedTasks());
    }

    public function test_evaluating_a_concept_answer_checks_the_generated_challenge(): void
    {
        $this->assertSame([LlmTask::GenerateConceptChallenge], LlmTask::EvaluateConceptAnswer->checkedTasks());
    }

    public function test_generation_tasks_check_nothing(): void
    {
        $this->assertSame([], LlmTask::GeneratePullRequest->checkedTasks());
    }

    public function test_validation_tasks_never_fall_back(): void
    {
        $this->assertFalse(LlmTask::ReviewPullRequestBlind->allowsFallback());
    }

    public function test_the_audit_never_falls_back(): void
    {
        $this->assertFalse(LlmTask::AuditEvaluation->allowsFallback());
    }

    public function test_generation_tasks_may_fall_back(): void
    {
        $this->assertTrue(LlmTask::GeneratePullRequest->allowsFallback());
    }

    public function test_judging_review_explanations_may_fall_back(): void
    {
        $this->assertTrue(LlmTask::JudgeReviewExplanations->allowsFallback());
    }
}
