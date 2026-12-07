<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Data\CommentOutcome;
use App\Data\ReviewEvaluation;
use App\Enums\ReviewVerdict;
use App\Models\PullRequest;
use App\Models\Review;

final class ReviewRepository
{
    public function create(PullRequest $pullRequest, ReviewVerdict $verdict, ReviewEvaluation $evaluation): Review
    {
        return Review::query()->create([
            'pull_request_id' => $pullRequest->id,
            'verdict' => $verdict,
            'comments' => array_map(fn (CommentOutcome $outcome): array => [
                'line' => $outcome->comment->line,
                'body' => $outcome->comment->body,
                'result' => $outcome->result->value,
                'issue_index' => $outcome->issueIndex,
                'feedback' => $outcome->feedback,
            ], $evaluation->outcomes),
            'issues_total' => $evaluation->issuesTotal,
            'issues_found' => $evaluation->issuesFound,
            'false_positives' => $evaluation->falsePositives,
            'verdict_correct' => $evaluation->verdictCorrect,
            'score' => $evaluation->score,
        ]);
    }
}
