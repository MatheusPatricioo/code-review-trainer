<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Every task sent to an LLM (spec section 9.1). Which provider runs each one is in config/llm.php;
 * the safety rules (local only, who checks whom, fallback) are fixed here, so no config can break them.
 */
enum LlmTask: string
{
    case GeneratePullRequest = 'generate_pull_request';
    case ReviewPullRequestBlind = 'review_pull_request_blind';
    case AuditEvaluation = 'audit_evaluation';
    case JudgeReviewExplanations = 'judge_review_explanations';
    case EvaluateDeepDive = 'evaluate_deep_dive';
    case GenerateTeachingExercise = 'generate_teaching_exercise';
    case CheckTeachingExercise = 'check_teaching_exercise';
    case SummarizeMistake = 'summarize_mistake';
    case ExplainConcept = 'explain_concept';
    case CorrectExercise = 'correct_exercise';
    case GenerateReadingExercise = 'generate_reading_exercise';
    case CheckFunctionDescription = 'check_function_description';
    case CorrectReadingExplanation = 'correct_reading_explanation';
    case WriteReportText = 'write_report_text';
    case ExtractResumeTechnologies = 'extract_resume_technologies';
    case GeneratePlacementQuestions = 'generate_placement_questions';
    case EvaluatePlacementAnswers = 'evaluate_placement_answers';
    case GenerateConceptChallenge = 'generate_concept_challenge';
    case CheckConceptChallenge = 'check_concept_challenge';
    case EvaluateConceptAnswer = 'evaluate_concept_answer';
    case SummarizeRealBug = 'summarize_real_bug';
    // Technical: `php artisan llm:ping` checks one provider directly, outside the task routing.
    case Ping = 'ping';

    /**
     * The resume holds personal data and never leaves the machine (LGPD).
     */
    public function isLocalOnly(): bool
    {
        return $this === self::ExtractResumeTechnologies;
    }

    /**
     * The tasks whose output this task checks: it must never run on the same provider and model as them.
     *
     * @return list<self>
     */
    public function checkedTasks(): array
    {
        return match ($this) {
            self::ReviewPullRequestBlind => [self::GeneratePullRequest],
            self::AuditEvaluation => [self::GeneratePullRequest, self::JudgeReviewExplanations],
            self::CheckFunctionDescription => [self::GenerateReadingExercise],
            self::CheckTeachingExercise => [self::GenerateTeachingExercise],
            self::EvaluatePlacementAnswers => [self::GeneratePlacementQuestions],
            self::CheckConceptChallenge, self::EvaluateConceptAnswer => [self::GenerateConceptChallenge],
            default => [],
        };
    }

    /**
     * Validation and audit wait for their own provider instead of falling back to another model.
     */
    public function allowsFallback(): bool
    {
        return $this->checkedTasks() === [];
    }
}
