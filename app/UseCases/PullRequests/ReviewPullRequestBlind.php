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
use App\Services\PullRequests\NumberedCode;
use Illuminate\Validation\Rule;

/**
 * The independent validator reviews the pull request without seeing the answer key (spec, section 5.4).
 */
final class ReviewPullRequestBlind
{
    public function __construct(
        private readonly JsonLlmService $jsonLlmService,
        private readonly PromptLoader $promptLoader,
        private readonly NumberedCode $numberedCode,
    ) {}

    /**
     * @param  list<PullRequestFile>  $files
     * @return list<BlindReviewFinding>
     */
    public function execute(string $title, string $description, array $files): array
    {
        $reviewableFiles = array_values(array_filter($files, fn (PullRequestFile $file): bool => $file->status !== 'deleted'));

        $payload = $this->jsonLlmService->request(
            new LlmRequest(
                LlmTask::ReviewPullRequestBlind,
                $this->promptLoader->load('pull_request_blind_review', []),
                $this->pullRequestText($title, $description, $files),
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
    private function pullRequestText(string $title, string $description, array $files): string
    {
        $text = "Title: {$title}\n\nDescription:\n{$description}";

        foreach ($files as $file) {
            $text .= $file->status === 'deleted'
                ? "\n\nFile: {$file->path} (deleted)"
                : "\n\nFile: {$file->path} ({$file->status})\n".$this->numberedCode->format($file->after);
        }

        return $text;
    }
}
