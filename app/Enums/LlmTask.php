<?php

declare(strict_types=1);

namespace App\Enums;

enum LlmTask: string
{
    case GenerateReadingExercise = 'generate_reading_exercise';
    case GeneratePullRequest = 'generate_pull_request';
    case ReviewPullRequestBlind = 'review_pull_request_blind';
    case JudgeReviewExplanations = 'judge_review_explanations';
}
