<?php

declare(strict_types=1);

namespace App\UseCases\Git;

use App\Data\AuthorGitCommit;
use App\Data\AuthorPullRequestJudgement;
use App\Data\LlmRequest;
use App\Enums\LlmTask;
use App\Models\AuthorSubmission;
use App\Repositories\AuthorSubmissionRepository;
use App\Services\Git\AuthorWorkflowEvaluator;
use App\Services\Llm\JsonLlmService;
use App\Services\Llm\PromptLoader;

/**
 * The author side of a pull request: the LLM judges whether the texts are clear, PHP checks the formats and scores.
 */
final class EvaluateAuthorSubmission
{
    public function __construct(
        private readonly JsonLlmService $jsonLlmService,
        private readonly PromptLoader $promptLoader,
        private readonly AuthorWorkflowEvaluator $evaluator,
        private readonly AuthorSubmissionRepository $submissions,
    ) {}

    public function execute(AuthorSubmission $submission): void
    {
        $commits = $submission->gitCommits();
        $response = $this->jsonLlmService->request(
            new LlmRequest(LlmTask::CorrectExercise, $this->promptLoader->load('judge_author_pull_request', []), $this->userPrompt($submission, $commits)),
            [
                'commits' => ['present', 'array', 'size:'.count($commits)],
                'commits.*.describes_change' => ['required', 'boolean'],
                'title_clear' => ['required', 'boolean'],
                'says_what' => ['required', 'boolean'],
                'says_why' => ['required', 'boolean'],
                'says_how_to_test' => ['required', 'boolean'],
                'feedback' => ['required', 'string'],
            ],
        );
        $payload = $response->payload;

        $judgement = new AuthorPullRequestJudgement(
            array_map(fn (array $commit): bool => (bool) $commit['describes_change'], array_values($payload['commits'])),
            (bool) $payload['title_clear'],
            (bool) $payload['says_what'],
            (bool) $payload['says_why'],
            (bool) $payload['says_how_to_test'],
            trim($payload['feedback']),
        );

        $this->submissions->markEvaluated($submission, $this->evaluator->scores($submission->branch, $commits, $judgement), $judgement, $response->answeredBy());
    }

    /**
     * @param  list<AuthorGitCommit>  $commits
     */
    private function userPrompt(AuthorSubmission $submission, array $commits): string
    {
        $exercise = $submission->exercise;
        $messages = array_map(
            fn (AuthorGitCommit $commit, int $position): string => ($position + 1).". ({$commit->changedLines} lines, {$commit->changedFiles} files) {$commit->message}",
            $commits,
            array_keys($commits),
        );

        return implode("\n\n", [
            "Task:\n{$exercise->statement}",
            "Code before:\n{$exercise->starting_code}",
            "Code after:\n{$exercise->answer}",
            "Commits, in order:\n".implode("\n", $messages),
            "Pull request title:\n{$submission->pull_request_title}",
            "Pull request description:\n".($submission->pull_request_description === '' ? '(empty)' : $submission->pull_request_description),
        ]);
    }
}
