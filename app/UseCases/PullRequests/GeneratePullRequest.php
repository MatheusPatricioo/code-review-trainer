<?php

declare(strict_types=1);

namespace App\UseCases\PullRequests;

use App\Data\AnswerKeyIssue;
use App\Data\PullRequestSpecification;
use App\Data\PullRequestTopic;
use App\Enums\Level;
use App\Enums\LlmTask;
use App\Enums\Track;
use App\Exceptions\ExerciseGenerationFailedException;
use App\Exceptions\InvalidGeneratedContentException;
use App\Exceptions\InvalidLlmResponseException;
use App\Models\PullRequest;
use App\Repositories\PullRequestRepository;
use App\Services\Llm\LlmModelResolver;
use App\Services\PullRequests\AnswerKeyCrossCheck;
use App\Services\PullRequests\DiffBuilder;
use App\Services\PullRequests\TopicPicker;
use Illuminate\Support\Facades\Log;

/**
 * Generates a pull request and only keeps it when the blind review of the validator agrees with the answer key.
 */
final class GeneratePullRequest
{
    public function __construct(
        private readonly AskGeneratorForPullRequest $askGenerator,
        private readonly ReviewPullRequestBlind $reviewBlind,
        private readonly AnswerKeyCrossCheck $crossCheck,
        private readonly TopicPicker $topicPicker,
        private readonly LlmModelResolver $modelResolver,
        private readonly PullRequestRepository $repository,
        private readonly DiffBuilder $diffBuilder,
    ) {}

    public function execute(): PullRequest
    {
        // Decided by the code, not by the LLM, and kept for every attempt.
        $withIssues = $this->randomFraction() >= (float) config('review.clean_pull_request_ratio');
        $level = Level::from((string) config('review.default_level'));
        $difficulty = random_int(...config('review.difficulty_range'));
        // The topic is picked in PHP, avoiding recent topics and the previous domain.
        $recentPullRequests = $this->repository->latest((int) config('review.recent_pull_requests_to_avoid'));
        $topic = $this->topicPicker->pick(
            config('domains.main'),
            $recentPullRequests->map(fn (PullRequest $recent): PullRequestTopic => $recent->pullRequestTopic())->values()->all(),
        );
        $problemsToAvoid = $recentPullRequests
            ->flatMap(fn (PullRequest $recent): array => array_map(
                fn (AnswerKeyIssue $issue): string => $issue->title,
                $recent->answerKey()->issues,
            ))
            ->unique()
            ->values()
            ->all();
        $maxAttempts = (int) config('review.max_generation_attempts');
        $lastProblem = '';

        for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {
            try {
                $pullRequest = $this->askGenerator->execute(new PullRequestSpecification(Track::Main, $level, $topic, $difficulty, $withIssues), $problemsToAvoid);
                $findings = $this->reviewBlind->execute($pullRequest->title, $pullRequest->description, $pullRequest->files);
            } catch (InvalidGeneratedContentException|InvalidLlmResponseException $exception) {
                $lastProblem = $exception->getMessage();
                Log::info('Generated pull request discarded.', ['attempt' => $attempt, 'problem' => $lastProblem]);

                continue;
            }

            $result = $this->crossCheck->check($pullRequest->answerKey, $findings);

            if ($result->accepted) {
                $saved = $this->repository->create($pullRequest, $this->diffBuilder->build($pullRequest->files));
                // Validation never falls back, so the configured model is the one that answered.
                $this->repository->markReady($saved, $this->modelLabel(LlmTask::ReviewPullRequestBlind));

                return $saved;
            }

            $lastProblem = implode(' ', $result->problems);
            Log::info('Generated pull request discarded by the validator.', ['attempt' => $attempt, 'problems' => $result->problems]);
        }

        throw ExerciseGenerationFailedException::afterAttempts('pull request', $maxAttempts, $lastProblem);
    }

    private function modelLabel(LlmTask $task): string
    {
        $model = $this->modelResolver->resolve($task);

        return "{$model->provider}/{$model->model}";
    }

    private function randomFraction(): float
    {
        return random_int(0, PHP_INT_MAX - 1) / PHP_INT_MAX;
    }
}
