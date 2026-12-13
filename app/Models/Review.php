<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Confidence;
use App\Enums\ReviewAction;
use App\Enums\ReviewStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $pull_request_id
 * @property ReviewAction $action
 * @property string|null $general_comment
 * @property string $consequence
 * @property int $time_spent_seconds
 * @property int $reference_time_seconds
 * @property float $speed_ratio
 * @property ReviewStatus $status
 * @property int|null $issues_total
 * @property int|null $issues_found
 * @property float|null $detection_rate
 * @property int|null $false_positive_count
 * @property float|null $explanation_score
 * @property float|null $severity_accuracy
 * @property bool|null $verdict_correct
 * @property float|null $comment_quality
 * @property float|null $prioritization_score
 * @property float|null $noise_ratio
 * @property float|null $actionability_score
 * @property float|null $concept_answer_score
 * @property float|null $depth_score
 * @property float|null $final_score
 * @property bool|null $passed
 * @property string|null $feedback
 * @property string|null $evaluated_by
 * @property Carbon|null $evaluated_at
 * @property string|null $evaluation_error
 * @property bool $needs_lesson
 * @property string|null $self_explanation
 * @property bool|null $self_explanation_correct
 * @property string|null $self_explanation_feedback
 * @property Confidence|null $confidence
 * @property-read Lesson|null $lesson
 * @property-read DeepDive|null $deepDive
 */
#[Fillable([
    'pull_request_id', 'action', 'general_comment', 'consequence', 'time_spent_seconds', 'reference_time_seconds', 'speed_ratio', 'status',
    'issues_total', 'issues_found', 'detection_rate', 'false_positive_count', 'explanation_score', 'severity_accuracy', 'verdict_correct',
    'comment_quality', 'prioritization_score', 'noise_ratio', 'actionability_score', 'concept_answer_score', 'depth_score',
    'final_score', 'passed', 'feedback', 'evaluated_by', 'evaluated_at', 'evaluation_error', 'needs_lesson',
    'self_explanation', 'self_explanation_correct', 'self_explanation_feedback', 'confidence',
])]
class Review extends Model
{
    protected function casts(): array
    {
        return [
            'action' => ReviewAction::class,
            'confidence' => Confidence::class,
            'status' => ReviewStatus::class,
            'speed_ratio' => 'float',
            'detection_rate' => 'float',
            'explanation_score' => 'float',
            'severity_accuracy' => 'float',
            'verdict_correct' => 'boolean',
            'self_explanation_correct' => 'boolean',
            'comment_quality' => 'float',
            'prioritization_score' => 'float',
            'noise_ratio' => 'float',
            'actionability_score' => 'float',
            'concept_answer_score' => 'float',
            'depth_score' => 'float',
            'final_score' => 'float',
            'passed' => 'boolean',
            'evaluated_at' => 'datetime',
            'needs_lesson' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<PullRequest, $this>
     */
    public function pullRequest(): BelongsTo
    {
        return $this->belongsTo(PullRequest::class);
    }

    /**
     * @return HasMany<EvaluationAudit, $this>
     */
    public function audits(): HasMany
    {
        return $this->hasMany(EvaluationAudit::class);
    }

    /**
     * @return HasMany<ReviewComment, $this>
     */
    public function comments(): HasMany
    {
        return $this->hasMany(ReviewComment::class)->orderBy('position');
    }

    /**
     * @return HasOne<ConceptQuestion, $this>
     */
    public function conceptQuestion(): HasOne
    {
        return $this->hasOne(ConceptQuestion::class);
    }

    /**
     * The deep dive of a dev_3 review.
     *
     * @return HasOne<DeepDive, $this>
     */
    public function deepDive(): HasOne
    {
        return $this->hasOne(DeepDive::class);
    }

    /**
     * The lesson this failed review started (spec, section 7).
     *
     * @return HasOne<Lesson, $this>
     */
    public function lesson(): HasOne
    {
        return $this->hasOne(Lesson::class);
    }
}
