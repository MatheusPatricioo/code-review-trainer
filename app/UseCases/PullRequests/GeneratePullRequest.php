<?php

declare(strict_types=1);

namespace App\UseCases\PullRequests;

use App\Data\AnswerKeyIssue;
use App\Data\PullRequestSpecification;
use App\Data\PullRequestTarget;
use App\Jobs\ValidateAnswerKeyJob;
use App\Models\PullRequest;
use App\Models\RealBugSource;
use App\Repositories\PullRequestRepository;
use App\Repositories\RealBugSourceRepository;
use App\Services\PullRequests\DiffBuilder;
use App\Services\PullRequests\IssuePresenceDraw;
use App\Services\RealBugs\RealBugDraw;
use App\Services\TrainingCodebase\PullRequestScopeDraw;

/**
 * Generates a pull request of the requested kind, saves it waiting for validation and sends it to the validation job.
 */
final class GeneratePullRequest
{
    public function __construct(
        private readonly AskGeneratorForPullRequest $askGenerator,
        private readonly IssuePresenceDraw $issuePresenceDraw,
        private readonly DiffBuilder $diffBuilder,
        private readonly PullRequestRepository $repository,
        private readonly PullRequestScopeDraw $scopeDraw,
        private readonly RealBugDraw $realBugDraw,
        private readonly RealBugSourceRepository $realBugSources,
    ) {}

    /**
     * @param  bool  $regenerateOnRejection  On demand: when the validator rejects it, generate another one (up to the attempt limit).
     */
    public function execute(PullRequestTarget $target, bool $regenerateOnRejection = false, int $attempt = 1): PullRequest
    {
        // Decided by the code, not by the LLM.
        $realBug = $this->realBugFor($target);
        $specification = $realBug === null
            ? PullRequestSpecification::for($target, $this->issuePresenceDraw->withIssues(), $this->scopeDraw->modulesFor($target->level, $target->topic->domain))
            // Spec 5.6: the real bug is recreated in the training codebase, and it is a bug, so the pull request has it.
            : PullRequestSpecification::for($target, true, $this->scopeDraw->modulesOf($target->topic->domain), $realBug->id, $realBug->pattern_summary);

        $generated = $this->askGenerator->execute($specification, $this->problemsOfRecentPullRequests());
        $pullRequest = $this->repository->create($generated, $this->diffBuilder->build($generated->files));

        if ($realBug !== null) {
            $this->realBugSources->markUsed($realBug);
        }

        ValidateAnswerKeyJob::dispatch($pullRequest->id, $attempt, $regenerateOnRejection);

        return $pullRequest;
    }

    /**
     * Only a real bug of the requested domain and topic: lessons, exams and "train this topic" keep their topic.
     */
    private function realBugFor(PullRequestTarget $target): ?RealBugSource
    {
        $source = $this->realBugSources->leastUsedFor($target->topic->domain, $target->topic->topic);

        return $source !== null && $this->realBugDraw->picksRealBug() ? $source : null;
    }

    /**
     * @return list<string>
     */
    private function problemsOfRecentPullRequests(): array
    {
        return $this->repository->latest((int) config('review.recent_pull_requests_to_avoid'))
            ->flatMap(fn (PullRequest $recent): array => array_map(
                fn (AnswerKeyIssue $issue): string => $issue->title,
                $recent->answerKey()->issues,
            ))
            ->unique()
            ->values()
            ->all();
    }
}
