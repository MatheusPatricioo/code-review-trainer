<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ReviewVerdict;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $pull_request_id
 * @property ReviewVerdict $verdict
 * @property list<array{file: string, line: int, body: string, result: string, issue_index: int|null, feedback: string}> $comments
 * @property int $issues_total
 * @property int $issues_found
 * @property int $false_positives
 * @property bool $verdict_correct
 * @property string $score
 */
#[Fillable(['pull_request_id', 'verdict', 'comments', 'issues_total', 'issues_found', 'false_positives', 'verdict_correct', 'score'])]
class Review extends Model
{
    protected function casts(): array
    {
        return [
            'verdict' => ReviewVerdict::class,
            'comments' => 'array',
            'verdict_correct' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<PullRequest, $this>
     */
    public function pullRequest(): BelongsTo
    {
        return $this->belongsTo(PullRequest::class);
    }
}
