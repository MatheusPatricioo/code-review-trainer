<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Data\ExerciseSlot;
use App\Enums\ExerciseStatus;
use App\Enums\ExerciseType;
use App\Enums\LessonStatus;
use App\Enums\ReviewAction;
use App\Enums\ReviewStatus;
use App\Models\Exercise;
use App\Models\Lesson;
use App\Models\MistakeSummary;
use App\Models\Review;
use App\Repositories\PullRequestRepository;

/**
 * Ready-made reviews, lessons, mistake summaries and exercises for the teaching tests.
 */
final class TeachingExamples
{
    /**
     * An evaluated review of a ready pull request (async_concurrency / job idempotency, dev_1, difficulty 2).
     *
     * @param  array<string, mixed>  $overrides
     */
    public static function failedReview(array $overrides = []): Review
    {
        $repository = new PullRequestRepository;
        $pullRequest = $repository->create(PullRequestExamples::generated(), diff: "--- a/x\n+++ b/x\n-old\n+new\n");
        $repository->markReady($pullRequest, 'groq/groq-model');

        return Review::query()->create([
            'pull_request_id' => $pullRequest->id,
            'action' => ReviewAction::ApproveAndMerge,
            'consequence' => 'Customers charged twice.',
            'time_spent_seconds' => 300,
            'reference_time_seconds' => 211,
            'speed_ratio' => 1.42,
            'status' => ReviewStatus::Evaluated,
            'final_score' => 4.0,
            'passed' => false,
            ...$overrides,
        ]);
    }

    public static function passedReview(): Review
    {
        return self::failedReview(['final_score' => 8.5, 'passed' => true]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    public static function lesson(Review $review, array $overrides = []): Lesson
    {
        return Lesson::query()->create([
            'review_id' => $review->id,
            'track' => 'main',
            'level' => 'dev_1',
            'domain' => 'async_concurrency',
            'topic' => 'job idempotency',
            'difficulty' => 2,
            'status' => LessonStatus::InProgress,
            ...$overrides,
        ]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    public static function mistakeSummary(Lesson $lesson, array $overrides = []): MistakeSummary
    {
        $summary = MistakeSummary::query()->create([
            'lesson_id' => $lesson->id,
            'round' => 1,
            'domain' => $lesson->domain,
            'topic' => $lesson->topic,
            'what_went_wrong' => ['Você aprovou um PR com SQL injection.'],
            'why_it_matters' => 'Qualquer pessoa lê ou apaga a tabela de pedidos.',
            'what_to_know' => ['Um placeholder separa o dado do comando.'],
            'how_to_recognize' => ['Variável concatenada dentro do SQL.'],
            'misread_code' => false,
            'generated_by' => 'ollama/qwen',
            ...$overrides,
        ]);
        $summary->reviews()->attach($lesson->review_id);

        return $summary;
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    public static function exercise(Lesson $lesson, array $overrides = []): Exercise
    {
        return Exercise::query()->create([
            'lesson_id' => $lesson->id,
            'round' => 1,
            'position' => 1,
            'type' => ExerciseType::FixCode,
            'difficulty' => 1,
            'statement' => 'Torne o job idempotente.',
            'starting_code' => "<?php\n\nfunction charge(): void {}\n",
            'hidden_tests' => "<?php\n\nfinal class ChargeTest extends PHPUnit\\Framework\\TestCase {}\n",
            'solution' => "<?php\n\nfunction charge(): void { /* fixed */ }\n",
            'status' => ExerciseStatus::Ready,
            'generated_by' => 'gemini/model',
            'validated_by' => 'groq/model',
            ...$overrides,
        ]);
    }

    /**
     * A valid answer of the mistake summary task.
     *
     * @return array<string, mixed>
     */
    public static function summaryPayload(): array
    {
        return [
            'mistakes' => ['Você aprovou um job que cobra duas vezes quando roda de novo.'],
            'impact' => 'Clientes cobrados em dobro e estorno manual.',
            'key_concepts' => ['Um job pode rodar mais de uma vez; por isso precisa dar o mesmo resultado se for repetido.'],
            'warning_signs' => ['Um efeito externo (cobrança, e-mail) sem chave de idempotência.'],
            'misread_code' => false,
        ];
    }

    /**
     * A valid answer of the concept explanation task.
     *
     * @return array{messages: list<string>}
     */
    public static function explanationPayload(): array
    {
        return ['messages' => ['Um job pode rodar duas vezes.', 'Por isso, guarde uma chave de idempotência.']];
    }

    public const string BUGGY_CODE = <<<'PHP'
        <?php

        function chargeOnce(array $charges, string $orderId): array
        {
            $charges[] = $orderId;

            return $charges;
        }

        PHP;

    public const string FIXED_CODE = <<<'PHP'
        <?php

        function chargeOnce(array $charges, string $orderId): array
        {
            if (! in_array($orderId, $charges, true)) {
                $charges[] = $orderId;
            }

            return $charges;
        }

        PHP;

    public const string HIDDEN_TESTS = <<<'PHP'
        <?php

        final class ChargeOnceTest extends PHPUnit\Framework\TestCase
        {
            public function test_a_retry_does_not_charge_again(): void
            {
                $this->assertSame(['A1'], chargeOnce(['A1'], 'A1'));
            }
        }

        PHP;

    /** FIXED_CODE with only the signature and the structure. */
    public const string FIXED_CODE_SKELETON = <<<'PHP'
        <?php

        function chargeOnce(array $charges, string $orderId): array
        {
            // Your code here.
        }

        PHP;

    /** HIDDEN_TESTS with only the class and the test method. */
    public const string HIDDEN_TESTS_SKELETON = <<<'PHP'
        <?php

        final class ChargeOnceTest extends PHPUnit\Framework\TestCase
        {
            public function test_a_retry_does_not_charge_again(): void
            {
                // Your test here.
            }
        }

        PHP;

    /** FIXED_CODE in blocks, in order, without "<?php". */
    public const array FIXED_CODE_BLOCKS = [
        "function chargeOnce(array \$charges, string \$orderId): array\n{",
        '    if (! in_array($orderId, $charges, true)) {',
        "        \$charges[] = \$orderId;\n    }",
        '    return $charges;',
        '}',
    ];

    /** HIDDEN_TESTS in blocks, in order, without "<?php". */
    public const array HIDDEN_TESTS_BLOCKS = [
        "final class ChargeOnceTest extends PHPUnit\\Framework\\TestCase\n{",
        "    public function test_a_retry_does_not_charge_again(): void\n    {",
        "        \$this->assertSame(['A1'], chargeOnce(['A1'], 'A1'));",
        "    }\n}",
    ];

    /**
     * A valid answer of the teaching exercise generator for each type.
     *
     * @return array<string, mixed>
     */
    public static function generatorPayload(ExerciseType $type): array
    {
        return match ($type) {
            ExerciseType::FixCode, ExerciseType::CompleteCode => [
                'statement' => 'O job cobra de novo quando roda duas vezes. Corrija chargeOnce.',
                'starting_code' => self::BUGGY_CODE,
                'hidden_tests' => self::HIDDEN_TESTS,
                'solution' => self::FIXED_CODE,
                'blocks' => self::FIXED_CODE_BLOCKS,
                'distractor_blocks' => [['code' => '    if (in_array($orderId, $charges, true)) {', 'replaces' => 1]],
                'hint' => 'Pense no que acontece quando o mesmo pedido chega duas vezes.',
                // The line of the check: line 5 of FIXED_CODE.
                'gap_lines' => [5],
                'skeleton_code' => self::FIXED_CODE_SKELETON,
            ],
            ExerciseType::WriteTest => [
                'statement' => 'Escreva um teste que falhe com este chargeOnce e passe quando ele for corrigido.',
                'starting_code' => self::BUGGY_CODE,
                'fixed_code' => self::FIXED_CODE,
                'solution' => self::HIDDEN_TESTS,
                'blocks' => self::HIDDEN_TESTS_BLOCKS,
                'distractor_blocks' => [['code' => "        \$this->assertSame(['A1', 'A1'], chargeOnce(['A1'], 'A1'));", 'replaces' => 2]],
                'hint' => 'O teste precisa chamar chargeOnce com um pedido que já foi cobrado.',
                // The assertion: line 7 of HIDDEN_TESTS.
                'gap_lines' => [7],
                'skeleton_code' => self::HIDDEN_TESTS_SKELETON,
            ],
            default => [
                'statement' => 'Por que um job que cobra precisa ser idempotente?',
                'solution' => 'Porque a fila pode rodar o job mais de uma vez; sem idempotência, o cliente paga em dobro.',
            ],
        };
    }

    /**
     * @return array{approved: bool, problems: string|null}
     */
    public static function validatorApproval(bool $approved = true, ?string $problems = null): array
    {
        return ['approved' => $approved, 'problems' => $problems];
    }

    public static function slot(ExerciseType $type, int $position = 3, int $difficulty = 2): ExerciseSlot
    {
        return new ExerciseSlot($position, $type, $difficulty);
    }

    /**
     * A valid answer of the exercise correction task: solves, creates no other problem, clean.
     *
     * @return array{solves_problem: bool, creates_new_problem: bool, is_clean: bool, feedback: string}
     */
    public static function correction(): array
    {
        return ['solves_problem' => true, 'creates_new_problem' => false, 'is_clean' => true, 'feedback' => 'Resolve: um retry não cobra de novo.'];
    }

    /**
     * A valid answer of the consolidated summary.
     *
     * @return array<string, mixed>
     */
    public static function consolidatedPayload(): array
    {
        return [
            'patterns' => ['Você não olha o que acontece quando a operação é repetida.'],
            'impact' => 'Cobranças em dobro e dados duplicados em produção.',
            'key_concepts' => ['Idempotência: repetir a operação dá o mesmo resultado.'],
            'warning_signs' => ['Efeito externo dentro de um job sem chave de idempotência.'],
            'exercise_plan' => ['Fazer 5 exercícios de idempotência de jobs.'],
        ];
    }
}
