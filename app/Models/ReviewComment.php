<?php

declare(strict_types=1);

namespace App\Models;

use App\Data\LineRange;
use App\Data\SubmittedComment;
use App\Enums\CommentResult;
use App\Enums\Severity;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $review_id
 * @property int $position
 * @property string $file
 * @property int $line_start
 * @property int $line_end
 * @property Severity $severity
 * @property string $body
 * @property string|null $suggested_fix
 * @property string|null $matched_issue_id
 * @property bool|null $is_alternative
 * @property bool|null $is_false_positive
 * @property bool|null $explanation_correct
 * @property bool|null $severity_correct
 * @property float|null $quality_score
 * @property string|null $feedback
 */
#[Fillable([
    'review_id', 'position', 'file', 'line_start', 'line_end', 'severity', 'body', 'suggested_fix',
    'matched_issue_id', 'is_alternative', 'is_false_positive', 'explanation_correct', 'severity_correct', 'quality_score', 'feedback',
])]
class ReviewComment extends Model
{
    protected function casts(): array
    {
        return [
            'severity' => Severity::class,
            'is_alternative' => 'boolean',
            'is_false_positive' => 'boolean',
            'explanation_correct' => 'boolean',
            'severity_correct' => 'boolean',
            'quality_score' => 'float',
        ];
    }

    /**
     * @return BelongsTo<Review, $this>
     */
    public function review(): BelongsTo
    {
        return $this->belongsTo(Review::class);
    }

    public function lines(): LineRange
    {
        return new LineRange($this->line_start, $this->line_end);
    }

    public function toSubmittedComment(): SubmittedComment
    {
        return new SubmittedComment($this->file, $this->lines(), $this->severity, $this->body, $this->suggested_fix);
    }

    /**
     * What the evaluation decided about this comment; null before the evaluation.
     */
    public function result(): ?CommentResult
    {
        return match (true) {
            $this->matched_issue_id !== null => $this->explanation_correct ? CommentResult::Found : CommentResult::WrongExplanation,
            $this->is_alternative === true => CommentResult::Alternative,
            $this->is_false_positive === true => CommentResult::FalsePositive,
            default => null,
        };
    }
}
