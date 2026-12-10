<?php

declare(strict_types=1);

namespace App\UseCases\Audit;

use App\Data\AnswerKeyIssue;
use App\Data\LlmRequest;
use App\Enums\LlmTask;
use App\Models\EvaluationAudit;
use App\Models\PullRequest;
use App\Models\RealBugSource;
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
    private const string REAL_BUG_INSTRUCTION = 'This pull request recreates a real bug, whose original fix comes after the answer key. '
        .'Decide "matches_original_bug": the main answer key issue is the same kind of bug the original fix corrected (same root cause, adapted to this code). '
        .'In "original_bug_notes", one short sentence in English when it does not match, or an empty string.';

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

        // Spec 8.9: a real bug is a known truth, so the answer key is also checked against the original fix.
        $realBug = $pullRequest->real_bug_source_id === null ? null : RealBugSource::query()->find($pullRequest->real_bug_source_id);
        $realBugRules = $realBug === null ? [] : [
            'matches_original_bug' => ['required', 'boolean'],
            'original_bug_notes' => ['present', 'nullable', 'string'],
        ];

        $payload = $this->jsonLlmService->request(
            new LlmRequest(
                LlmTask::AuditEvaluation,
                $this->promptLoader->load('audit_answer_key', ['real_bug_instruction' => $realBug === null ? '' : self::REAL_BUG_INSTRUCTION]),
                "Pull request ({$pullRequest->level->value}, {$pullRequest->domain} / {$pullRequest->topic}):\n{$pullRequest->title}\n{$pullRequest->description}"
                    ."\n\nCode:\n".$this->filesText->format($pullRequest->files())
                    ."\n\nAnswer key issues:\n".json_encode($issues, self::JSON_FLAGS)
                    .($realBug === null ? '' : "\n\nOriginal fix of the real bug this pull request recreates ({$realBug->project}):\n"
                        .mb_substr($realBug->content, 0, (int) config('real_bugs.max_source_characters'))),
            ),
            [
                'issues' => ['present', 'array', 'size:'.count($issueIds)],
                'issues.*.id' => ['required', 'string', 'distinct', Rule::in($issueIds)],
                'issues.*.exists' => ['required', 'boolean'],
                'issues.*.explanation_correct' => ['required', 'boolean'],
                'issues.*.notes' => ['present', 'nullable', 'string'],
                'unlisted_problem' => ['present', 'nullable', 'string'],
                ...$realBugRules,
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
            $this->comparator->compare(
                $answerKey,
                array_values($checks),
                (string) ($payload['unlisted_problem'] ?? ''),
                $realBug === null ? null : (bool) $payload['matches_original_bug'],
                (string) ($payload['original_bug_notes'] ?? ''),
            ),
        );
    }
}
