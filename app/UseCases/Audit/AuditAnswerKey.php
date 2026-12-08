<?php

declare(strict_types=1);

namespace App\UseCases\Audit;

use App\Data\AnswerKeyIssue;
use App\Data\LlmRequest;
use App\Enums\LlmTask;
use App\Models\EvaluationAudit;
use App\Models\PullRequest;
use App\Repositories\EvaluationAuditRepository;
use App\Services\Audit\AnswerKeyAuditComparator;
use App\Services\Llm\JsonLlmService;
use App\Services\Llm\LlmModelResolver;
use App\Services\Llm\PromptLoader;
use App\Services\PullRequests\PullRequestFilesText;
use Illuminate\Validation\Rule;

/**
 * The independent validator checks an answer key (spec, section 8.9): each issue exists and is explained right,
 * and no problem was left out.
 */
final class AuditAnswerKey
{
    private const int JSON_FLAGS = JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR;

    public function __construct(
        private readonly JsonLlmService $jsonLlmService,
        private readonly PromptLoader $promptLoader,
        private readonly LlmModelResolver $modelResolver,
        private readonly PullRequestFilesText $filesText,
        private readonly AnswerKeyAuditComparator $comparator,
        private readonly EvaluationAuditRepository $audits,
    ) {}

    public function execute(PullRequest $pullRequest): EvaluationAudit
    {
        $auditor = $this->modelResolver->resolve(LlmTask::AuditEvaluation);
        $answerKey = $pullRequest->answerKey();
        $issueIds = array_map(fn (AnswerKeyIssue $issue): string => $issue->id, $answerKey->issues);

        $issues = array_map(fn (AnswerKeyIssue $issue): array => [
            'id' => $issue->id,
            'file' => $issue->file,
            'lines' => $issue->lines->label(),
            'severity' => $issue->severity->value,
            'title' => $issue->title,
            'explanation' => $issue->explanation,
            'fix' => $issue->fix,
        ], $answerKey->issues);

        $payload = $this->jsonLlmService->request(
            new LlmRequest(
                LlmTask::AuditEvaluation,
                $this->promptLoader->load('audit_answer_key', []),
                "Pull request ({$pullRequest->level->value}, {$pullRequest->domain} / {$pullRequest->topic}):\n{$pullRequest->title}\n{$pullRequest->description}"
                    ."\n\nCode:\n".$this->filesText->format($pullRequest->files())
                    ."\n\nAnswer key issues:\n".json_encode($issues, self::JSON_FLAGS),
            ),
            [
                'issues' => ['present', 'array', 'size:'.count($issueIds)],
                'issues.*.id' => ['required', 'string', 'distinct', Rule::in($issueIds)],
                'issues.*.exists' => ['required', 'boolean'],
                'issues.*.explanation_correct' => ['required', 'boolean'],
                'issues.*.notes' => ['present', 'nullable', 'string'],
                'unlisted_problem' => ['present', 'nullable', 'string'],
            ],
        )->payload;

        $checks = array_map(fn (array $check): array => [
            'id' => (string) $check['id'],
            'exists' => (bool) $check['exists'],
            'explanation_correct' => (bool) $check['explanation_correct'],
            'notes' => (string) ($check['notes'] ?? ''),
        ], $payload['issues']);

        return $this->audits->createForAnswerKey(
            $pullRequest,
            "{$auditor->provider}/{$auditor->model}",
            $this->comparator->compare($answerKey, array_values($checks), (string) ($payload['unlisted_problem'] ?? '')),
        );
    }
}
