<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ExamPart;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One pull request slot of a level exam: the core asks for a domain, the adaptive part for a topic.
 *
 * @property int $id
 * @property int $level_exam_attempt_id
 * @property ExamPart $part
 * @property int $position
 * @property string $domain
 * @property string|null $topic
 * @property int $difficulty
 * @property int|null $pull_request_id
 * @property Carbon|null $generation_requested_at
 * @property-read LevelExamAttempt $attempt
 * @property-read PullRequest|null $pullRequest
 */
#[Fillable(['level_exam_attempt_id', 'part', 'position', 'domain', 'topic', 'difficulty', 'pull_request_id', 'generation_requested_at'])]
class LevelExamItem extends Model
{
    protected function casts(): array
    {
        return [
            'part' => ExamPart::class,
            'difficulty' => 'integer',
            'generation_requested_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<LevelExamAttempt, $this>
     */
    public function attempt(): BelongsTo
    {
        return $this->belongsTo(LevelExamAttempt::class, 'level_exam_attempt_id');
    }

    /**
     * @return BelongsTo<PullRequest, $this>
     */
    public function pullRequest(): BelongsTo
    {
        return $this->belongsTo(PullRequest::class);
    }
}
