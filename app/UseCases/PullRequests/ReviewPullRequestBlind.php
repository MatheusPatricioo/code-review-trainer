<?php

declare(strict_types=1);

namespace App\UseCases\PullRequests;

use App\Data\BlindReviewFinding;
use App\Data\LineRange;
use App\Data\LlmRequest;
use App\Data\PullRequestFile;
use App\Enums\LlmTask;
use App\Enums\Severity;
use App\Services\Llm\JsonLlmService;
use App\Services\Llm\PromptLoader;
use App\Services\PullRequests\PullRequestFilesText;
use Illuminate\Validation\Rule;

/**
 * The independent validator reviews the pull request without seeing the answer key (spec, section 5.4).
 */
final class ReviewPullRequestBlind
{
    public function __construct(
        private readonly JsonLlmService $jsonLlmService,
        private readonly PromptLoader $promptLoader,
        private readonly PullRequestFilesText $filesText,
    ) {}

    /**
     * @param  list<PullRequestFile>  $files
     * @param  string|null  $codebaseContext  For a training codebase pull request: the same project context the generator saw.
     * @return list<BlindReviewFinding>
     */
    public function execute(string $title, string $description, array $files, ?string $codebaseContext = null): array
    {
        $reviewableFiles = array_values(array_filter($files, fn (PullRequestFile $file): bool => $file->status !== 'deleted'));

        $payload = $this->jsonLlmService->request(
            new LlmRequest(
                LlmTask::ReviewPullRequestBlind,
                $this->promptLoader->load('pull_request_blind_review', []),
                $this->pullRequestText($title, $description, $files, $codebaseContext),
            ),
            [
                'findings' => ['present', 'array'],
                'findings.*.file' => ['required', Rule::in(array_map(fn (PullRequestFile $file): string => $file->path, $reviewableFiles))],
                'findings.*.line_start' => ['required', 'integer', 'min:1'],
                'findings.*.line_end' => ['required', 'integer', 'min:1'],
                'findings.*.severity' => ['required', 'in:'.implode(',', array_column(Severity::cases(), 'value'))],
                'findings.*.explanation' => ['required', 'string'],
            ],
        )->payload;

        return array_map(fn (array $finding): BlindReviewFinding => new BlindReviewFinding(
            $finding['file'],
            new LineRange($finding['line_start'], $finding['line_end']),
            Severity::from($finding['severity']),
            $finding['explanation'],
        ), $payload['findings']);
    }

    /**
     * @param  list<PullRequestFile>  $files
     */
    private function pullRequestText(string $title, string $description, array $files, ?string $codebaseContext): string
    {
        $project = $codebaseContext === null
            ? ''
            : "The pull request changes this project. Its conventions and current files (before the change):\n\n{$codebaseContext}\n---\n\n";

        return $project."Title: {$title}\n\nDescription:\n{$description}\n\n".$this->filesText->format($files);
    }
}
