<?php

declare(strict_types=1);

namespace App\Models;

use App\Data\AnswerKey;
use App\Data\PullRequestFile;
use App\Data\PullRequestTarget;
use App\Data\PullRequestTopic;
use App\Enums\Level;
use App\Enums\PullRequestOrigin;
use App\Enums\PullRequestScope;
use App\Enums\PullRequestStatus;
use App\Enums\Track;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $language
 * @property Track $track
 * @property Level $level
 * @property string $domain
 * @property string $topic
 * @property int $difficulty
 * @property string $title
 * @property string $description
 * @property list<array{path: string, status: string, before: string, after: string}> $files
 * @property string $diff
 * @property bool $has_issues
 * @property array<string, mixed> $answer_key
 * @property PullRequestStatus $status
 * @property string|null $rejection_reason
 * @property Carbon|null $validated_at
 * @property string $generated_by
 * @property string|null $validated_by
 * @property PullRequestScope $scope
 * @property list<string> $modules
 * @property PullRequestOrigin $origin
 * @property int|null $real_bug_source_id
 * @property string|null $git_provider
 * @property int|null $git_number
 * @property string|null $git_url
 * @property Carbon|null $git_published_at
 * @property-read Review|null $review
 */
#[Fillable([
    'language', 'track', 'level', 'domain', 'topic', 'difficulty', 'title', 'description', 'files', 'diff',
    'has_issues', 'answer_key', 'status', 'rejection_reason', 'validated_at', 'generated_by', 'validated_by',
    'scope', 'modules', 'origin', 'real_bug_source_id', 'git_provider', 'git_number', 'git_url', 'git_published_at',
])]
// Never serialized: the answer key only reaches the page after the review is submitted.
#[Hidden(['answer_key'])]
class PullRequest extends Model
{
    protected function casts(): array
    {
        return [
            'track' => Track::class,
            'level' => Level::class,
            'difficulty' => 'integer',
            'files' => 'array',
            'has_issues' => 'boolean',
            'answer_key' => 'array',
            'status' => PullRequestStatus::class,
            'validated_at' => 'datetime',
            'git_published_at' => 'datetime',
            'git_number' => 'integer',
            'scope' => PullRequestScope::class,
            'modules' => 'array',
            'origin' => PullRequestOrigin::class,
        ];
    }

    public function pullRequestTopic(): PullRequestTopic
    {
        return new PullRequestTopic($this->domain, $this->topic);
    }

    /**
     * The kind of pull request this is, to generate another one like it.
     */
    public function target(): PullRequestTarget
    {
        return new PullRequestTarget($this->track, $this->level, $this->pullRequestTopic(), $this->difficulty);
    }

    /**
     * @return list<PullRequestFile>
     */
    public function files(): array
    {
        return array_map(fn (array $file): PullRequestFile => PullRequestFile::fromArray($file), $this->files);
    }

    /**
     * Files that can be commented (a deleted file has no lines left) and how many lines each one has.
     *
     * @return array<string, int>
     */
    public function commentableLineCounts(): array
    {
        $lineCounts = [];

        foreach ($this->files() as $file) {
            if ($file->status !== 'deleted') {
                $lineCounts[$file->path] = count(explode("\n", $file->after));
            }
        }

        return $lineCounts;
    }

    public function answerKey(): AnswerKey
    {
        return AnswerKey::fromArray($this->answer_key);
    }

    /**
     * The level exam slot that took this pull request, if any.
     *
     * @return HasOne<LevelExamItem, $this>
     */
    public function examItem(): HasOne
    {
        return $this->hasOne(LevelExamItem::class);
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
