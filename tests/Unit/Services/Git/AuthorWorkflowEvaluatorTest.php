<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Git;

use App\Data\AuthorGitCommit;
use App\Data\AuthorPullRequestJudgement;
use App\Services\Git\AuthorWorkflowEvaluator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class AuthorWorkflowEvaluatorTest extends TestCase
{
    private AuthorWorkflowEvaluator $evaluator;

    protected function setUp(): void
    {
        $this->evaluator = new AuthorWorkflowEvaluator(['feat', 'fix'], maxHeaderLength: 72, maxCommits: 3, maxCommitLines: 100);
    }

    #[DataProvider('validBranches')]
    public function test_a_branch_with_a_type_and_a_short_description_is_valid(string $branch): void
    {
        $this->assertNull($this->evaluator->branchProblem($branch));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function validBranches(): array
    {
        return ['words' => ['fix/validate-order-id'], 'one word' => ['feat/discounts'], 'digits' => ['fix/2fa-code']];
    }

    #[DataProvider('invalidBranches')]
    public function test_a_branch_out_of_the_pattern_has_a_problem(string $branch): void
    {
        $this->assertNotNull($this->evaluator->branchProblem($branch));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function invalidBranches(): array
    {
        return [
            'no type' => ['validate-order-id'],
            'unknown type' => ['bug/validate-order-id'],
            'no description' => ['fix/'],
            'upper case' => ['fix/Validate-Order'],
            'underscore' => ['fix/validate_order'],
            'trailing hyphen' => ['fix/validate-'],
        ];
    }

    #[DataProvider('validMessages')]
    public function test_a_conventional_commit_is_valid(string $message): void
    {
        $this->assertNull($this->evaluator->commitProblem($message));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function validMessages(): array
    {
        return [
            'without scope' => ['fix: validate id type before charging'],
            'with scope' => ['fix(orders): validate id type before charging'],
            'breaking change' => ['feat(orders)!: drop the old id'],
            'with a body' => ["fix: validate id type\n\nA very long body is fine, because only the first line has a limit of characters to respect."],
            'at the limit' => ['fix: '.str_repeat('a', 67)],
        ];
    }

    #[DataProvider('invalidMessages')]
    public function test_a_message_out_of_the_pattern_says_what_is_wrong(string $message, string $problem): void
    {
        $this->assertStringContainsString($problem, (string) $this->evaluator->commitProblem($message));
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function invalidMessages(): array
    {
        return [
            'unknown type' => ['update: validate id', 'tipo "update"'],
            'no colon' => ['fix validate id', 'tipo(escopo): descrição'],
            'empty scope' => ['fix(): validate id', 'tipo(escopo): descrição'],
            'no space after the colon' => ['fix:validate id', 'tipo(escopo): descrição'],
            'empty description' => ['fix(orders): ', 'falta a descrição'],
            'too long' => ['fix: '.str_repeat('a', 68), '72 caracteres'],
        ];
    }

    public function test_a_few_small_commits_have_no_size_problem(): void
    {
        $this->assertNull($this->evaluator->sizeProblem([$this->commit(lines: 100), $this->commit()]));
    }

    public function test_a_giant_commit_is_a_size_problem(): void
    {
        $this->assertStringContainsString('101 linhas', (string) $this->evaluator->sizeProblem([$this->commit(lines: 101)]));
    }

    public function test_too_many_commits_are_a_size_problem(): void
    {
        $this->assertStringContainsString('4 commits', (string) $this->evaluator->sizeProblem(array_fill(0, 4, $this->commit())));
    }

    public function test_everything_right_scores_ten(): void
    {
        $scores = $this->evaluator->scores('fix/id', [$this->commit()], $this->judgement());

        $this->assertSame([10.0, 10.0, 10.0], [$scores->branch, $scores->commits, $scores->pullRequest]);
    }

    public function test_a_wrong_branch_name_scores_zero(): void
    {
        $this->assertSame(0.0, $this->evaluator->scores('my-branch', [$this->commit()], $this->judgement())->branch);
    }

    public function test_half_of_a_commit_is_the_format_and_half_the_description(): void
    {
        $commits = [$this->commit('fixed'), $this->commit()];

        // First: no format, describes (5). Second: format, does not describe (5).
        $this->assertSame(5.0, $this->evaluator->scores('fix/id', $commits, $this->judgement(describes: [true, false]))->commits);
    }

    public function test_a_size_problem_takes_two_points_of_the_commits(): void
    {
        $this->assertSame(8.0, $this->evaluator->scores('fix/id', [$this->commit(lines: 500)], $this->judgement())->commits);
    }

    public function test_the_commit_score_never_goes_below_zero(): void
    {
        $this->assertSame(0.0, $this->evaluator->scores('fix/id', [$this->commit('wip', lines: 500)], $this->judgement(describes: [false]))->commits);
    }

    public function test_a_pull_request_without_how_to_test_loses_its_points(): void
    {
        $judgement = new AuthorPullRequestJudgement([true], titleClear: true, saysWhat: true, saysWhy: true, saysHowToTest: false, feedback: '');

        $this->assertSame(8.0, $this->evaluator->scores('fix/id', [$this->commit()], $judgement)->pullRequest);
    }

    private function commit(string $message = 'fix: validate id', int $lines = 4): AuthorGitCommit
    {
        return new AuthorGitCommit($message, $lines, 1);
    }

    /**
     * @param  list<bool>  $describes
     */
    private function judgement(array $describes = [true]): AuthorPullRequestJudgement
    {
        return new AuthorPullRequestJudgement($describes, titleClear: true, saysWhat: true, saysWhy: true, saysHowToTest: true, feedback: 'Bom.');
    }
}
