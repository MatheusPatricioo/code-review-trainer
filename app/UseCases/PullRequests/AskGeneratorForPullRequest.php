<?php

declare(strict_types=1);

namespace App\UseCases\PullRequests;

use App\Data\AcceptableAlternative;
use App\Data\AnswerKey;
use App\Data\AnswerKeyIssue;
use App\Data\GeneratedPullRequest;
use App\Data\LineRange;
use App\Data\LlmRequest;
use App\Data\PullRequestTopic;
use App\Enums\IssueSeverity;
use App\Enums\LlmTask;
use App\Exceptions\InvalidGeneratedContentException;
use App\Services\Llm\JsonLlmService;
use App\Services\Llm\PromptLoader;
use App\Services\PullRequests\CodeExcerptLocator;
use App\Services\PullRequests\PhpSyntaxChecker;

/**
 * Asks the generator for a pull request with its answer key; the answer key's line numbers are found in PHP.
 */
final class AskGeneratorForPullRequest
{
    private const string ISSUES_INSTRUCTION = 'The pull request MUST contain 1 or 2 real problems (at least one "blocker" or "major") that a careful reviewer should catch before merging. The problems MUST be about the topic above: do not add problems of other kinds.';

    private const string CLEAN_INSTRUCTION = 'The pull request MUST be correct and ready to merge: no bugs, no security or performance problems. It must deal with the topic above and handle it correctly. "issues" must be an empty list. Still include distractors that look suspicious but are correct.';

    public function __construct(
        private readonly JsonLlmService $jsonLlmService,
        private readonly PromptLoader $promptLoader,
        private readonly CodeExcerptLocator $excerptLocator,
        private readonly PhpSyntaxChecker $syntaxChecker,
    ) {}

    /**
     * @param  list<string>  $problemsToAvoid  Problems of the recent pull requests, so topics do not repeat.
     */
    public function execute(PullRequestTopic $topic, bool $withIssues, array $problemsToAvoid): GeneratedPullRequest
    {
        $systemPrompt = $this->promptLoader->load('pull_request', [
            'domain' => $topic->domain,
            'topic' => $topic->topic,
            'issue_instruction' => $withIssues ? self::ISSUES_INSTRUCTION : self::CLEAN_INSTRUCTION,
            'avoid_instruction' => $this->avoidInstruction($problemsToAvoid),
        ]);

        $response = $this->jsonLlmService->request(
            new LlmRequest(LlmTask::GeneratePullRequest, $systemPrompt, 'Write the pull request now.'),
            $this->rules($withIssues),
        );
        $payload = $response->payload;

        $code = str_replace("\r\n", "\n", trim($payload['code']));
        $syntaxError = $this->syntaxChecker->findError($code);

        if ($syntaxError !== null) {
            throw new InvalidGeneratedContentException("The generated code has a syntax error: {$syntaxError}");
        }

        return new GeneratedPullRequest(
            $topic,
            trim($payload['title']),
            trim($payload['description']),
            trim($payload['file_path']),
            $code,
            new AnswerKey(
                array_map(fn (array $issue): AnswerKeyIssue => new AnswerKeyIssue(
                    $this->locate($code, $issue['code_excerpt']),
                    IssueSeverity::from($issue['severity']),
                    $issue['title'],
                    $issue['explanation'],
                    $issue['suggested_fix'] ?? '',
                ), $payload['issues']),
                array_map(fn (array $alternative): AcceptableAlternative => new AcceptableAlternative(
                    $this->locate($code, $alternative['code_excerpt']),
                    $alternative['explanation'],
                ), $payload['acceptable_alternatives'] ?? []),
            ),
            $response->answeredBy(),
        );
    }

    /**
     * @param  list<string>  $problemsToAvoid
     */
    private function avoidInstruction(array $problemsToAvoid): string
    {
        if ($problemsToAvoid === []) {
            return '';
        }

        return 'Recent pull requests were about these problems: '.implode('; ', $problemsToAvoid).'. '
            .'Do NOT use them again, nor close variations of them (same root cause in another place): pick a different kind of problem.';
    }

    private function locate(string $code, string $excerpt): LineRange
    {
        return $this->excerptLocator->locate($code, $excerpt)
            ?? throw new InvalidGeneratedContentException("The answer key quotes code that is not in the file: {$excerpt}");
    }

    /**
     * @return array<string, mixed>
     */
    private function rules(bool $withIssues): array
    {
        $severities = 'in:'.implode(',', array_column(IssueSeverity::cases(), 'value'));

        return [
            'title' => ['required', 'string', 'max:200'],
            'description' => ['required', 'string'],
            'file_path' => ['required', 'string', 'max:200'],
            'code' => ['required', 'string'],
            'issues' => $withIssues ? ['present', 'array', 'min:1', 'max:3'] : ['present', 'array', 'max:0'],
            'issues.*.code_excerpt' => ['required', 'string'],
            'issues.*.severity' => ['required', $severities],
            'issues.*.title' => ['required', 'string'],
            'issues.*.explanation' => ['required', 'string'],
            'issues.*.suggested_fix' => ['nullable', 'string'],
            'acceptable_alternatives' => ['sometimes', 'array'],
            'acceptable_alternatives.*.code_excerpt' => ['required', 'string'],
            'acceptable_alternatives.*.explanation' => ['required', 'string'],
        ];
    }
}
