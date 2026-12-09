<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Data\PullRequestTopic;
use App\Enums\ChallengeType;
use App\Enums\Level;
use App\Enums\PullRequestStatus;
use App\Exceptions\InvalidLlmResponseException;
use App\Jobs\Middleware\RetryWhenLlmRateLimited;
use App\UseCases\Challenges\GenerateConceptChallenge;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

/**
 * Generates one concept challenge. A rejected challenge or an invalid answer leads to a new try, up to the limit of
 * config/tracks/ai.php.
 */
final class GenerateConceptChallengeJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 10;

    public int $backoff = 60;

    public function __construct(
        public readonly Level $level,
        public readonly ChallengeType $type,
        public readonly int $difficulty,
        public readonly PullRequestTopic $topic,
        public readonly int $attempt = 1,
    ) {}

    /**
     * @return list<object>
     */
    public function middleware(): array
    {
        return [app(RetryWhenLlmRateLimited::class)];
    }

    public function handle(GenerateConceptChallenge $generateChallenge): void
    {
        try {
            $challenge = $generateChallenge->execute($this->level, $this->type, $this->difficulty, $this->topic);
            $problem = $challenge->status === PullRequestStatus::Rejected ? (string) $challenge->rejection_reason : null;
        } catch (InvalidLlmResponseException $exception) {
            $problem = $exception->getMessage();
        }

        if ($problem === null) {
            return;
        }

        Log::info('Generated concept challenge discarded.', ['attempt' => $this->attempt, 'problem' => $problem]);

        if ($this->attempt < (int) config('tracks.ai.max_generation_attempts')) {
            self::dispatch($this->level, $this->type, $this->difficulty, $this->topic, $this->attempt + 1);
        }
    }
}
