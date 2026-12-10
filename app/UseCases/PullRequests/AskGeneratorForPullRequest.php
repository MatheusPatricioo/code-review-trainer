<?php

declare(strict_types=1);

namespace App\UseCases\PullRequests;

use App\Data\GeneratedPullRequest;
use App\Data\LlmRequest;
use App\Data\PullRequestSpecification;
use App\Enums\Level;
use App\Enums\LlmTask;
use App\Enums\Severity;
use App\Enums\Track;
use App\Services\Llm\JsonLlmService;
use App\Services\Llm\PromptLoader;
use App\Services\PullRequests\GeneratedPullRequestParser;
use App\Services\TrainingCodebase\CodebaseContextBuilder;
use App\Services\TrainingCodebase\TrainingCodebaseFileAnchor;

/**
 * Asks the generator for a pull request and its answer key, following a specification decided in PHP.
 */
final class AskGeneratorForPullRequest
{
    private const string LANGUAGE = 'php';

    private const string CLEAN_INSTRUCTION = 'The pull request MUST be correct and ready to merge: no bugs, no security or performance problems. '
        .'It must deal with the topic above and handle it correctly. "issues" must be an empty list. Still include distractors that look suspicious but are correct.';

    public function __construct(
        private readonly JsonLlmService $jsonLlmService,
        private readonly PromptLoader $promptLoader,
        private readonly GeneratedPullRequestParser $parser,
        private readonly CodebaseContextBuilder $codebaseContext,
        private readonly TrainingCodebaseFileAnchor $fileAnchor,
    ) {}

    /**
     * @param  list<string>  $problemsToAvoid  Problems of the recent pull requests, so they do not repeat.
     */
    public function execute(PullRequestSpecification $specification, array $problemsToAvoid): GeneratedPullRequest
    {
        $level = $specification->level;

        $systemPrompt = $this->promptLoader->load('generate_pull_request', [
            'language' => self::LANGUAGE,
            'level' => $level->value,
            'level_guidelines' => $level->generationGuidelines(),
            'difficulty' => $specification->difficulty,
            'domain' => $specification->topic->domain,
            'topic' => $specification->topic->topic,
            'track_instruction' => $specification->track === Track::Ai ? $this->promptLoader->load('ai_track_pull_request_rules', []) : '',
            'issue_instruction' => $specification->withIssues ? $this->issuesInstruction($level) : self::CLEAN_INSTRUCTION,
            'avoid_instruction' => $this->avoidInstruction($problemsToAvoid),
            'codebase_instruction' => $this->codebaseInstruction($specification),
            'real_bug_instruction' => $specification->realBugPattern === null ? '' : 'This pull request recreates a bug that really happened in an open source project. '
                ."The bug pattern: {$specification->realBugPattern}\n"
                .'Make the main issue of the answer key this same KIND of mistake, adapted to the topic and to this code, as a developer of this project would write it. '
                .'Do NOT copy the original code, names or project: recreate the pattern.',
            'deep_dive_instruction' => $level->expectsDeepDive()
                ? 'list 2 to 5 concepts a specialist should bring up when going deeper into this pull request (trade-offs, guarantees, internals).'
                : 'always an empty list at this level.',
        ]);

        $response = $this->jsonLlmService->request(
            new LlmRequest(LlmTask::GeneratePullRequest, $systemPrompt, 'Write the pull request now.'),
            $this->rules($specification),
        );

        $payload = $response->payload;

        if ($specification->modules !== null) {
            $payload['files'] = $this->fileAnchor->anchor($payload['files']);
        }

        return $this->parser->parse($payload, $specification, $response->answeredBy());
    }

    /**
     * Spec 5.5: a change to the training codebase, with its conventions and the files of the modules involved.
     */
    private function codebaseInstruction(PullRequestSpecification $specification): string
    {
        if ($specification->modules === null) {
            return '';
        }

        return $this->promptLoader->load('training_codebase_pull_request_rules', [
            'modules' => implode(', ', $specification->modules),
            'context_problem_instruction' => match (true) {
                ! $specification->withIssues => 'The pull request is correct: it follows every convention of ARCHITECTURE.md and reuses what the project already has.',
                $specification->level->isEntryLevel() => 'One of the problems MAY be one that only shows to who knows the rest of the project (see the list below), as long as it is about the topic.',
                default => 'At least one problem MUST be one that only shows to who knows the rest of the project (see the list below), still about the topic.',
            },
            'context' => $this->codebaseContext->build($specification->modules),
        ]);
    }

    private function issuesInstruction(Level $level): string
    {
        $count = $level->isEntryLevel() ? 'ONE main real problem (at most 2 issues in total)' : '1 to 3 real problems';

        return "The pull request MUST contain {$count}, at least one \"blocker\" or \"major\", that a careful reviewer should catch before merging. "
            .'The problems MUST be about the topic above: do not add problems of other kinds.';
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

    /**
     * The shape of the answer; PHP then checks what the rules cannot (GeneratedPullRequestParser).
     *
     * @return array<string, mixed>
     */
    private function rules(PullRequestSpecification $specification): array
    {
        $isEntryLevel = $specification->level->isEntryLevel();
        $severities = 'in:'.implode(',', array_column(Severity::cases(), 'value'));

        return [
            'title' => ['required', 'string', 'max:200'],
            'description' => ['required', 'string'],
            'files' => ['required', 'array', 'min:1', 'max:'.($isEntryLevel ? 2 : 5)],
            'files.*.path' => ['required', 'string', 'max:200'],
            'files.*.status' => ['required', 'in:added,modified,deleted'],
            'files.*.before' => ['present', 'nullable', 'string'],
            'files.*.after' => ['present', 'nullable', 'string'],
            'answer_key' => ['required', 'array'],
            'answer_key.issues' => $specification->withIssues
                ? ['present', 'array', 'min:1', 'max:'.($isEntryLevel ? 2 : 4)]
                : ['present', 'array', 'max:0'],
            'answer_key.issues.*.file' => ['required', 'string'],
            'answer_key.issues.*.code_excerpt' => ['required', 'string'],
            'answer_key.issues.*.title' => ['required', 'string'],
            'answer_key.issues.*.explanation' => ['required', 'string'],
            'answer_key.issues.*.severity' => ['required', $severities],
            'answer_key.issues.*.fix' => ['nullable', 'string'],
            'answer_key.acceptable_alternative_findings' => ['present', 'array'],
            'answer_key.acceptable_alternative_findings.*.file' => ['required', 'string'],
            'answer_key.acceptable_alternative_findings.*.code_excerpt' => ['required', 'string'],
            'answer_key.acceptable_alternative_findings.*.explanation' => ['required', 'string'],
            'answer_key.distractors' => ['required', 'array', 'min:1'],
            'answer_key.distractors.*.file' => ['required', 'string'],
            'answer_key.distractors.*.code_excerpt' => ['required', 'string'],
            'answer_key.distractors.*.why_it_is_correct' => ['required', 'string'],
            'answer_key.concept_question.question' => ['required', 'string'],
            'answer_key.concept_question.expected_answer' => ['required', 'string'],
            'answer_key.consequences.approve_and_merge' => ['required', 'string'],
            'answer_key.consequences.request_changes' => ['required', 'string'],
            'answer_key.consequences.comment' => ['required', 'string'],
            'answer_key.expected_deep_dive_concepts' => $specification->level->expectsDeepDive()
                ? ['required', 'array', 'min:1', 'max:5']
                : ['sometimes', 'array'],
            'answer_key.expected_deep_dive_concepts.*' => ['string'],
        ];
    }
}
