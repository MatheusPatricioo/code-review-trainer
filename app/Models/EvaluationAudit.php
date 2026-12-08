<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\AuditKind;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * An audit of a review evaluation or of an answer key (spec 8.9 and 9.2).
 *
 * @property int $id
 * @property AuditKind $kind
 * @property int|null $review_id
 * @property int $pull_request_id
 * @property string $auditor
 * @property float|null $score
 * @property bool|null $passed
 * @property bool $agreed
 * @property list<array{type: string, original: mixed, audit: mixed}> $divergences
 * @property string|null $notes
 * @property Carbon $created_at
 * @property-read Review|null $review
 * @property-read PullRequest $pullRequest
 */
#[Fillable(['kind', 'review_id', 'pull_request_id', 'auditor', 'score', 'passed', 'agreed', 'divergences', 'notes'])]
class EvaluationAudit extends Model
{
    public const string HUMAN_AUDITOR = 'human';

    protected function casts(): array
    {
        return [
            'kind' => AuditKind::class,
            'score' => 'float',
            'passed' => 'boolean',
            'agreed' => 'boolean',
            'divergences' => 'array',
        ];
    }

    /**
     * @return BelongsTo<Review, $this>
     */
    public function review(): BelongsTo
    {
        return $this->belongsTo(Review::class);
    }

    /**
     * @return BelongsTo<PullRequest, $this>
     */
    public function pullRequest(): BelongsTo
    {
        return $this->belongsTo(PullRequest::class);
    }
}
