<?php

declare(strict_types=1);

namespace App\Services\PullRequests;

use App\Data\AcceptableAlternative;
use App\Data\AnswerKey;
use App\Data\AnswerKeyIssue;
use App\Data\ConceptQuestion;
use App\Data\Distractor;
use App\Data\GeneratedPullRequest;
use App\Data\LineRange;
use App\Data\PullRequestConsequences;
use App\Data\PullRequestFile;
use App\Data\PullRequestSpecification;
use App\Enums\Severity;
use App\Exceptions\InvalidGeneratedContentException;

/**
 * Turns the generator's JSON (already validated by shape) into a pull request, checking in PHP what the
 * LLM often gets wrong: the answer key quotes code instead of line numbers, and PHP finds the lines
 * in the file after the change; PHP files must parse; the answer key must match what was asked.
 */
final class GeneratedPullRequestParser
{
    public function __construct(
        private readonly CodeExcerptLocator $excerptLocator,
        private readonly PhpSyntaxChecker $syntaxChecker,
    ) {}

    /**
     * @param  array<string, mixed>  $payload
     */
    public function parse(array $payload, PullRequestSpecification $specification, string $generatedBy): GeneratedPullRequest
    {
        $files = $this->files($payload['files']);
        $filesByPath = [];

        foreach ($files as $file) {
            $filesByPath[$file->path] = $file;
        }

        $answerKey = $this->answerKey($payload['answer_key'], $filesByPath, $specification);
        $this->checkIssuesMatchTheSpecification($answerKey, $specification);

        return new GeneratedPullRequest(
            $specification->track,
            $specification->level,
            $specification->topic,
            $specification->difficulty,
            trim($payload['title']),
            trim($payload['description']),
            $files,
            $answerKey,
            $generatedBy,
            $specification->scope(),
            $specification->modules ?? [],
            $specification->origin(),
            $specification->realBugSourceId,
        );
    }

    /**
     * @param  list<array<string, string>>  $filesPayload
     * @return list<PullRequestFile>
     */
    private function files(array $filesPayload): array
    {
        $files = [];
        $paths = [];

        foreach ($filesPayload as $filePayload) {
            $path = trim($filePayload['path']);
            $status = $filePayload['status'];

            if (in_array($path, $paths, true)) {
                throw new InvalidGeneratedContentException("The pull request has the file {$path} twice.");
            }

            $file = new PullRequestFile(
                $path,
                $status,
                $status === 'added' ? '' : $this->normalize($filePayload['before'] ?? ''),
                $status === 'deleted' ? '' : $this->normalize($filePayload['after'] ?? ''),
            );
            $this->checkSyntax($file);

            $paths[] = $path;
            $files[] = $file;
        }

        return $files;
    }

    private function checkSyntax(PullRequestFile $file): void
    {
        if (! str_ends_with($file->path, '.php') || $file->status === 'deleted') {
            return;
        }

        $syntaxError = $this->syntaxChecker->findError($file->after);

        if ($syntaxError !== null) {
            throw new InvalidGeneratedContentException("The file {$file->path} has a syntax error: {$syntaxError}");
        }
    }

    /**
     * @param  array<string, mixed>  $answerKeyPayload
     * @param  array<string, PullRequestFile>  $filesByPath
     */
    private function answerKey(array $answerKeyPayload, array $filesByPath, PullRequestSpecification $specification): AnswerKey
    {
        $issues = [];

        foreach (array_values($answerKeyPayload['issues']) as $index => $issue) {
            $issues[] = new AnswerKeyIssue(
                'issue-'.($index + 1),
                $issue['file'],
                $this->locate($filesByPath, $issue['file'], $issue['code_excerpt']),
                Severity::from($issue['severity']),
                trim($issue['title']),
                trim($issue['explanation']),
                trim($issue['fix'] ?? ''),
            );
        }

        $conceptQuestion = $answerKeyPayload['concept_question'];
        $consequences = $answerKeyPayload['consequences'];

        return new AnswerKey(
            $issues,
            array_map(fn (array $alternative): AcceptableAlternative => new AcceptableAlternative(
                $alternative['file'],
                $this->locate($filesByPath, $alternative['file'], $alternative['code_excerpt']),
                trim($alternative['explanation']),
            ), array_values($answerKeyPayload['acceptable_alternative_findings'] ?? [])),
            array_map(fn (array $distractor): Distractor => new Distractor(
                $distractor['file'],
                $this->locate($filesByPath, $distractor['file'], $distractor['code_excerpt']),
                trim($distractor['why_it_is_correct']),
            ), array_values($answerKeyPayload['distractors'] ?? [])),
            new ConceptQuestion(trim($conceptQuestion['question']), trim($conceptQuestion['expected_answer'])),
            new PullRequestConsequences(
                trim($consequences['approve_and_merge']),
                trim($consequences['request_changes']),
                trim($consequences['comment']),
            ),
            $specification->level->expectsDeepDive()
                ? array_values(array_map('trim', $answerKeyPayload['expected_deep_dive_concepts'] ?? []))
                : [],
        );
    }

    /**
     * @param  array<string, PullRequestFile>  $filesByPath
     */
    private function locate(array $filesByPath, string $path, string $excerpt): LineRange
    {
        $file = $filesByPath[$path]
            ?? throw new InvalidGeneratedContentException("The answer key points to {$path}, which is not in the pull request.");

        if ($file->status === 'deleted') {
            throw new InvalidGeneratedContentException("The answer key points to {$path}, which the pull request deletes.");
        }

        return $this->excerptLocator->locate($file->after, $excerpt)
            ?? throw new InvalidGeneratedContentException("The answer key quotes code that is not in {$path}: {$excerpt}");
    }

    private function checkIssuesMatchTheSpecification(AnswerKey $answerKey, PullRequestSpecification $specification): void
    {
        if (! $specification->withIssues && $answerKey->hasIssues()) {
            throw new InvalidGeneratedContentException('The pull request was meant to be correct, but the answer key lists issues.');
        }

        $hasRelevantIssue = array_filter($answerKey->issues, fn (AnswerKeyIssue $issue): bool => $issue->severity->isRelevant()) !== [];

        if ($specification->withIssues && ! $hasRelevantIssue) {
            throw new InvalidGeneratedContentException('The pull request was meant to have a real problem, but no issue is blocker or major.');
        }
    }

    private function normalize(string $content): string
    {
        return str_replace("\r\n", "\n", $content);
    }
}
