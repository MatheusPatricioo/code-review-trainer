<?php

declare(strict_types=1);

namespace App\Enums;

enum LlmTask: string
{
    case GenerateReadingExercise = 'generate_reading_exercise';
    case GeneratePullRequest = 'generate_pull_request';
    case ReviewPullRequestBlind = 'review_pull_request_blind';
    case JudgeReviewExplanations = 'judge_review_explanations';

    /**
     * Fixed in code, not in config: whoever writes content never checks it.
     */
    public function role(): LlmRole
    {
        return match ($this) {
            self::GenerateReadingExercise, self::GeneratePullRequest => LlmRole::Generator,
            self::ReviewPullRequestBlind, self::JudgeReviewExplanations => LlmRole::Validator,
        };
    }
}
