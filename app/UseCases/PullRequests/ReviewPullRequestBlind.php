<?php

declare(strict_types=1);

namespace App\UseCases\PullRequests;

use App\Data\BlindReviewFinding;
use App\Data\GeneratedPullRequest;
use App\Data\LineRange;
use App\Data\LlmRequest;
use App\Enums\LlmTask;
use App\Enums\Severity;
use App\Services\Llm\JsonLlmService;
use App\Services\Llm\PromptLoader;
use App\Services\PullRequests\NumberedCode;

/**
 * The independent validator reviews the pull request without seeing the answer key.
 */
final class ReviewPullRequestBlind
{
    public function __construct(
        private readonly JsonLlmService $jsonLlmService,
        private readonly PromptLoader $promptLoader,
        private readonly NumberedCode $numberedCode,
    ) {}

    /**
     * @return list<BlindReviewFinding>
     */
    public function execute(GeneratedPullRequest $pullRequest): array
    {
        $pullRequestText = "Title: {$pullRequest->title}\n\nDescription:\n{$pullRequest->description}\n\n"
            ."File: {$pullRequest->files[0]->path}\n\n".$this->numberedCode->format($pullRequest->files[0]->after);

        $payload = $this->jsonLlmService->request(
            new LlmRequest(LlmTask::ReviewPullRequestBlind, $this->promptLoader->load('pull_request_blind_review', []), $pullRequestText),
            [
                'findings' => ['present', 'array'],
                'findings.*.line_start' => ['required', 'integer', 'min:1'],
                'findings.*.line_end' => ['required', 'integer', 'min:1'],
                'findings.*.severity' => ['required', 'in:'.implode(',', array_column(Severity::cases(), 'value'))],
                'findings.*.explanation' => ['required', 'string'],
            ],
        )->payload;

        return array_map(fn (array $finding): BlindReviewFinding => new BlindReviewFinding(
            new LineRange($finding['line_start'], $finding['line_end']),
            Severity::from($finding['severity']),
            $finding['explanation'],
        ), $payload['findings']);
    }
}
