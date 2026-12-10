<?php

declare(strict_types=1);

namespace Tests\Support;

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
use App\Data\PullRequestTopic;
use App\Enums\Level;
use App\Enums\PullRequestScope;
use App\Enums\Severity;
use App\Enums\Track;

/**
 * Ready-made pull requests and answer keys for tests.
 */
final class PullRequestExamples
{
    public const string FILE_PATH = 'app/Jobs/ChargeOrder.php';

    public static function answerKeyWithOneIssue(): AnswerKey
    {
        return new AnswerKey(
            issues: [new AnswerKeyIssue('issue-1', self::FILE_PATH, new LineRange(5, 6), Severity::Blocker, 'Charge is not idempotent', 'A retry charges again.', 'Store the charge id.')],
            acceptableAlternatives: [new AcceptableAlternative(self::FILE_PATH, new LineRange(3, 3), 'Could log the order id.')],
            distractors: [new Distractor(self::FILE_PATH, new LineRange(8, 8), 'The early return is intended.')],
            conceptQuestion: new ConceptQuestion('Why must a charging job be idempotent?', 'Jobs can run more than once.'),
            consequences: new PullRequestConsequences('Customers charged twice.', 'The author adds an idempotency key.', 'The bug ships later.'),
            expectedDeepDiveConcepts: [],
        );
    }

    public static function cleanAnswerKey(): AnswerKey
    {
        return new AnswerKey(
            issues: [],
            acceptableAlternatives: [],
            distractors: [new Distractor(self::FILE_PATH, new LineRange(8, 8), 'The early return is intended.')],
            conceptQuestion: new ConceptQuestion('Why is the early return safe?', 'The order is already paid.'),
            consequences: new PullRequestConsequences('Merged, pipeline green.', 'Delivery delayed for nothing.', 'No impact.'),
            expectedDeepDiveConcepts: [],
        );
    }

    /**
     * @param  list<string>  $modules
     * @param  list<PullRequestFile>|null  $files
     */
    public static function generated(
        ?AnswerKey $answerKey = null,
        ?PullRequestTopic $topic = null,
        Level $level = Level::Dev1,
        PullRequestScope $scope = PullRequestScope::Isolated,
        array $modules = [],
        ?array $files = null,
    ): GeneratedPullRequest {
        return new GeneratedPullRequest(
            track: Track::Main,
            level: $level,
            topic: $topic ?? new PullRequestTopic('async_concurrency', 'job idempotency'),
            difficulty: 2,
            title: 'Charge orders in a job',
            description: 'Moves the charge to a queued job.',
            files: $files ?? [new PullRequestFile(self::FILE_PATH, 'modified', "<?php\n\nold();\n", self::code())],
            answerKey: $answerKey ?? self::answerKeyWithOneIssue(),
            generatedBy: 'gemini/gemini-model',
            scope: $scope,
            modules: $modules,
        );
    }

    public static function specification(Level $level = Level::Dev1, bool $withIssues = true): PullRequestSpecification
    {
        return new PullRequestSpecification($level->track(), $level, new PullRequestTopic('async_concurrency', 'job idempotency'), 2, $withIssues);
    }

    /**
     * What the generator answers (before PHP finds the lines), for a pull request with one issue.
     *
     * @return array<string, mixed>
     */
    public static function generatorPayload(): array
    {
        return [
            'title' => 'Charge orders in a job',
            'description' => 'Moves the charge to a queued job.',
            'files' => [
                ['path' => self::FILE_PATH, 'status' => 'modified', 'before' => "<?php\n\nold();\n", 'after' => self::code()],
            ],
            'answer_key' => [
                'issues' => [[
                    'file' => self::FILE_PATH,
                    'code_excerpt' => '$gateway->charge($this->order);',
                    'title' => 'Charge is not idempotent',
                    'explanation' => 'A retry charges again.',
                    'severity' => 'blocker',
                    'fix' => 'Store the charge id.',
                ]],
                'acceptable_alternative_findings' => [
                    ['file' => self::FILE_PATH, 'code_excerpt' => 'final class ChargeOrder', 'explanation' => 'Could log the order id.'],
                ],
                'distractors' => [
                    ['file' => self::FILE_PATH, 'code_excerpt' => 'return;', 'why_it_is_correct' => 'The early return is intended.'],
                ],
                'concept_question' => ['question' => 'Why must a charging job be idempotent?', 'expected_answer' => 'Jobs can run more than once.'],
                'consequences' => [
                    'approve_and_merge' => 'Customers charged twice.',
                    'request_changes' => 'The author adds an idempotency key.',
                    'comment' => 'The bug ships later.',
                ],
                'expected_deep_dive_concepts' => [],
            ],
        ];
    }

    public static function code(): string
    {
        return implode("\n", [
            '<?php',
            '',
            'final class ChargeOrder',
            '{',
            '    public function handle(Gateway $gateway): void',
            '    {',
            '        $gateway->charge($this->order);',
            '        return;',
            '    }',
            '}',
        ]);
    }
}
