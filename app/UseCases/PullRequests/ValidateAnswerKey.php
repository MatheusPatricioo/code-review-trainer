<?php

declare(strict_types=1);

namespace App\UseCases\PullRequests;

use App\Data\CrossCheckResult;
use App\Enums\LlmTask;
use App\Enums\PullRequestScope;
use App\Exceptions\InvalidLlmResponseException;
use App\Models\PullRequest;
use App\Repositories\PullRequestRepository;
use App\Services\Llm\LlmModelResolver;
use App\Services\PullRequests\AnswerKeyCrossCheck;
use App\Services\TrainingCodebase\CodebaseContextBuilder;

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
        private readonly CodebaseContextBuilder $codebaseContext,
    ) {}

    public function execute(PullRequest $pullRequest): CrossCheckResult
    {
        // Resolved first: refuses (SameModelValidationException) before any call when the validator is the generator.
        // Validation never falls back, so this configured model is the one that answers.
        $validator = $this->modelResolver->resolve(LlmTask::ReviewPullRequestBlind);
        $validatedBy = "{$validator->provider}/{$validator->model}";

        try {
            // The validator sees what the generator saw (spec 5.5), so it can judge the problems of context too.
            $codebaseContext = $pullRequest->scope === PullRequestScope::TrainingCodebase ? $this->codebaseContext->build($pullRequest->modules) : null;
            $findings = $this->reviewBlind->execute($pullRequest->title, $pullRequest->description, $pullRequest->files(), $codebaseContext);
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
