<?php

declare(strict_types=1);

namespace App\Services\Llm;

use App\Data\LlmModel;
use App\Enums\LlmTask;
use App\Exceptions\LlmRateLimitedException;
use Illuminate\Cache\RateLimiter;

/**
 * Counts the calls to each provider per minute and per day (in the cache store, Redis in the app)
 * and refuses a call that would go beyond the free-tier limits of config/llm.php.
 */
final class ProviderRateLimiter
{
    private const int MINUTE_SECONDS = 60;

    private const int DAY_SECONDS = 86400;

    /**
     * @param  array<string, array{per_minute?: int|null, per_day?: int|null}>  $limitsByProvider
     */
    public function __construct(
        private readonly RateLimiter $rateLimiter,
        private readonly array $limitsByProvider,
    ) {}

    /**
     * Counts one call, or refuses it (without counting) when a limit is already reached.
     */
    public function acquire(LlmTask $task, LlmModel $model): void
    {
        $limits = $this->limitsByProvider[$model->provider] ?? [];
        $windows = [
            'per minute' => [$this->minuteKey($model->provider), $limits['per_minute'] ?? null],
            'per day' => [$this->dayKey($model->provider), $limits['per_day'] ?? null],
        ];

        foreach ($windows as $windowName => [$key, $maxCalls]) {
            if ($maxCalls !== null && $this->rateLimiter->tooManyAttempts($key, (int) $maxCalls)) {
                throw LlmRateLimitedException::limitReached(
                    $task,
                    $model,
                    $this->rateLimiter->availableIn($key),
                    "limit of {$maxCalls} calls {$windowName} in config/llm.php",
                );
            }
        }

        $this->rateLimiter->hit($this->minuteKey($model->provider), self::MINUTE_SECONDS);
        $this->rateLimiter->hit($this->dayKey($model->provider), self::DAY_SECONDS);
    }

    public function callsThisMinute(string $provider): int
    {
        return (int) $this->rateLimiter->attempts($this->minuteKey($provider));
    }

    private function minuteKey(string $provider): string
    {
        return "llm:{$provider}:minute";
    }

    private function dayKey(string $provider): string
    {
        return "llm:{$provider}:day";
    }
}
