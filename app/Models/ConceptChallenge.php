<?php

declare(strict_types=1);

namespace App\Models;

use App\Data\ConceptAnswerKey;
use App\Enums\ChallengeType;
use App\Enums\Level;
use App\Enums\PullRequestStatus;
use App\Enums\Track;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * A concept or scenario challenge of the AI track (spec 9.2). It goes through the same states as a pull request:
 * validating, then ready or rejected.
 *
 * @property int $id
 * @property Track $track
 * @property Level $level
 * @property string $domain
 * @property string $topic
 * @property ChallengeType $type
 * @property int $difficulty
 * @property string $statement
 * @property array<string, mixed> $answer_key
 * @property PullRequestStatus $status
 * @property string|null $rejection_reason
 * @property string $generated_by
 * @property string|null $validated_by
 * @property Carbon|null $validated_at
 * @property-read ConceptAnswer|null $answer
 */
#[Fillable(['track', 'level', 'domain', 'topic', 'type', 'difficulty', 'statement', 'answer_key', 'status', 'rejection_reason', 'generated_by', 'validated_by', 'validated_at'])]
// Never serialized: the answer key only reaches the page after I answer.
#[Hidden(['answer_key'])]
class ConceptChallenge extends Model
{
    protected function casts(): array
    {
        return [
            'track' => Track::class,
            'level' => Level::class,
            'type' => ChallengeType::class,
            'difficulty' => 'integer',
            'answer_key' => 'array',
            'status' => PullRequestStatus::class,
            'validated_at' => 'datetime',
        ];
    }

    /**
     * @return HasOne<ConceptAnswer, $this>
     */
    public function answer(): HasOne
    {
        return $this->hasOne(ConceptAnswer::class);
    }

    public function answerKey(): ConceptAnswerKey
    {
        return ConceptAnswerKey::fromArray($this->answer_key);
    }
}
