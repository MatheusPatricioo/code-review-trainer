<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Data\PullRequestTopic;
use App\Enums\Level;
use App\Enums\ReviewAction;
use App\Enums\ReviewStatus;
use App\Events\ReviewEvaluated;
use App\Models\PullRequest;
use App\Models\Review;
use App\Repositories\PullRequestRepository;

/**
 * Pull requests and evaluated reviews for the level tests.
 */
final class LevelExamples
{
    public static function readyPullRequest(string $domain = 'database', string $topic = 'indexes', int $difficulty = 2, Level $level = Level::Dev1): PullRequest
    {
        $repository = new PullRequestRepository;
        $pullRequest = $repository->create(PullRequestExamples::generated(topic: new PullRequestTopic($domain, $topic), level: $level), diff: '');
        $pullRequest->update(['difficulty' => $difficulty]);
        $repository->markReady($pullRequest, 'groq/groq-model');

        return $pullRequest;
    }

    /**
     * Saves an evaluated review and dispatches ReviewEvaluated, as the evaluation job does.
     */
    public static function evaluate(PullRequest $pullRequest, float $score): Review
    {
        $review = Review::query()->create([
            'pull_request_id' => $pullRequest->id,
            'action' => ReviewAction::RequestChanges,
            'consequence' => 'Orders lose their index.',
            'time_spent_seconds' => 300,
            'reference_time_seconds' => 300,
            'speed_ratio' => 1.0,
            'status' => ReviewStatus::Evaluated,
            'final_score' => $score,
            'passed' => $score >= 7,
            'evaluated_at' => now(),
        ]);
        ReviewEvaluated::dispatch($review);

        return $review;
    }

    /**
     * @param  list<float|int>  $scores
     */
    public static function trainingReviews(Level $level, array $scores): void
    {
        foreach ($scores as $score) {
            self::evaluate(self::readyPullRequest(level: $level), (float) $score);
        }
    }
}
