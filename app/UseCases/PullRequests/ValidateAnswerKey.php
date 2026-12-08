<?php

declare(strict_types=1);

namespace App\UseCases\PullRequests;

use App\Data\CrossCheckResult;
use App\Enums\LlmTask;
use App\Exceptions\InvalidLlmResponseException;
use App\Models\PullRequest;
use App\Repositories\PullRequestRepository;
use App\Services\Llm\LlmModelResolver;
use App\Services\PullRequests\AnswerKeyCrossCheck;

/**
 * Second opinion on a generated pull request (spec, section 5.4): the independent validator reviews it blind,
 * PHP compares that review with the answer key, and the pull request becomes ready or rejected.
 */
final class ValidateAnswerKey
{
    public function __construct(
        private readonly ReviewPullRequestBlind $reviewBlind,
        private readonly AnswerKeyCrossCheck $crossCheck,
        private readonly LlmModelResolver $modelResolver,
        private readonly PullRequestRepository $repository,
    ) {}

    public function execute(PullRequest $pullRequest): CrossCheckResult
    {
        // Resolved first: refuses (SameModelValidationException) before any call when the validator is the generator.
        // Validation never falls back, so this configured model is the one that answers.
        $validator = $this->modelResolver->resolve(LlmTask::ReviewPullRequestBlind);
        $validatedBy = "{$validator->provider}/{$validator->model}";

        try {
            $findings = $this->reviewBlind->execute($pullRequest->title, $pullRequest->description, $pullRequest->files());
        } catch (InvalidLlmResponseException $exception) {
            $result = new CrossCheckResult(false, ["The validator did not answer with a valid review: {$exception->getMessage()}"]);
            $this->repository->markRejected($pullRequest, $validatedBy, $result->problems[0]);

            return $result;
        }

        $result = $this->crossCheck->check($pullRequest->answerKey(), $findings);

        if ($result->accepted) {
            $this->repository->markReady($pullRequest, $validatedBy);
        } else {
            $this->repository->markRejected($pullRequest, $validatedBy, implode(' ', $result->problems));
        }

        return $result;
    }
}
