<?php

declare(strict_types=1);

namespace App\Models;

use App\Data\AnswerKey;
use App\Data\PullRequestTopic;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property int $id
 * @property string $domain
 * @property string $topic
 * @property string $title
 * @property string $description
 * @property string $file_path
 * @property string $code
 * @property bool $has_issues
 * @property array{issues: list<array<string, mixed>>, acceptable_alternatives: list<array<string, mixed>>} $answer_key
 * @property string $generated_by
 * @property string $validated_by
 * @property-read Review|null $review
 */
#[Fillable(['domain', 'topic', 'title', 'description', 'file_path', 'code', 'has_issues', 'answer_key', 'generated_by', 'validated_by'])]
#[Hidden(['answer_key'])]
class PullRequest extends Model
{
    protected function casts(): array
    {
        return [
            'has_issues' => 'boolean',
            'answer_key' => 'array',
        ];
    }

    public function pullRequestTopic(): PullRequestTopic
    {
        return new PullRequestTopic($this->domain, $this->topic);
    }

    public function answerKey(): AnswerKey
    {
        return AnswerKey::fromArray($this->answer_key);
    }

    /**
     * @return HasOne<Review, $this>
     */
    public function review(): HasOne
    {
        return $this->hasOne(Review::class);
    }

    public function isReviewed(): bool
    {
        return $this->review !== null;
    }
}
