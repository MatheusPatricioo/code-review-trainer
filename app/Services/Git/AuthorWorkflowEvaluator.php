<?php

declare(strict_types=1);

namespace App\Services\Git;

use App\Data\AuthorGitCommit;
use App\Data\AuthorPullRequestJudgement;
use App\Data\AuthorWorkflowScores;

/**
 * Spec 3.2.1: the rules of the author side in PHP: branch name, Conventional Commits format, size of the commits and
 * the scores. The LLM only says whether the messages and the description are clear.
 */
final class AuthorWorkflowEvaluator
{
    private const float COMMIT_FORMAT_POINTS = 5.0;

    private const float COMMIT_DESCRIPTION_POINTS = 5.0;

    private const float SIZE_PENALTY = 2.0;

    /**
     * @param  list<string>  $types  allowed types of branches and commits
     */
    public function __construct(
        private readonly array $types,
        private readonly int $maxHeaderLength,
        private readonly int $maxCommits,
        private readonly int $maxCommitLines,
    ) {}

    public function branchProblem(string $branch): ?string
    {
        [$type, $description] = [...explode('/', $branch, 2), ''];

        return match (true) {
            ! str_contains($branch, '/') => 'O nome deve seguir tipo/descricao-curta, como fix/validate-order-id.',
            ! in_array($type, $this->types, true) => "O tipo \"{$type}\" não existe. Use: ".implode(', ', $this->types).'.',
            preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', $description) !== 1 => 'A descrição deve ter só letras minúsculas, números e hífens, como validate-order-id.',
            default => null,
        };
    }

    public function commitProblem(string $message): ?string
    {
        $header = rtrim(strtok($message, "\n") ?: '');

        if (preg_match('/^([A-Za-z]+)(?:\([^()]+\))?!?:(?:\s+(.*))?$/u', $header, $parts) !== 1) {
            return 'A mensagem deve seguir tipo(escopo): descrição. O escopo é opcional.';
        }

        return match (true) {
            ! in_array($parts[1], $this->types, true) => "O tipo \"{$parts[1]}\" não existe. Use: ".implode(', ', $this->types).'.',
            trim($parts[2] ?? '') === '' => 'A mensagem tem o tipo, mas falta a descrição.',
            mb_strlen($header) > $this->maxHeaderLength => "A primeira linha passa de {$this->maxHeaderLength} caracteres.",
            default => null,
        };
    }

    /**
     * Neither one giant commit with everything nor dozens of them.
     *
     * @param  list<AuthorGitCommit>  $commits
     */
    public function sizeProblem(array $commits): ?string
    {
        $count = count($commits);
        $largest = max([0, ...array_map(fn (AuthorGitCommit $commit): int => $commit->changedLines, $commits)]);

        return match (true) {
            $count > $this->maxCommits => "São {$count} commits para um exercício: junte os que fazem parte da mesma mudança (até {$this->maxCommits}).",
            $largest > $this->maxCommitLines => "Um commit muda {$largest} linhas: divida em partes menores (até {$this->maxCommitLines}).",
            default => null,
        };
    }

    /**
     * @param  list<AuthorGitCommit>  $commits
     */
    public function scores(string $branch, array $commits, AuthorPullRequestJudgement $judgement): AuthorWorkflowScores
    {
        return new AuthorWorkflowScores(
            $this->branchProblem($branch) === null ? 10.0 : 0.0,
            $this->commitsScore($commits, $judgement->commitsDescribeChange),
            ($judgement->titleClear ? 4.0 : 0.0) + ($judgement->saysWhat ? 2.0 : 0.0) + ($judgement->saysWhy ? 2.0 : 0.0) + ($judgement->saysHowToTest ? 2.0 : 0.0),
        );
    }

    /**
     * @param  list<AuthorGitCommit>  $commits
     * @param  list<bool>  $describesChange
     */
    private function commitsScore(array $commits, array $describesChange): float
    {
        if ($commits === []) {
            return 0.0;
        }

        $points = 0.0;

        foreach ($commits as $position => $commit) {
            $points += $this->commitProblem($commit->message) === null ? self::COMMIT_FORMAT_POINTS : 0.0;
            $points += $describesChange[$position] ? self::COMMIT_DESCRIPTION_POINTS : 0.0;
        }

        $penalty = $this->sizeProblem($commits) === null ? 0.0 : self::SIZE_PENALTY;

        return max(0.0, round($points / count($commits), 1) - $penalty);
    }
}
