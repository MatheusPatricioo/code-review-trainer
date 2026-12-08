<?php

declare(strict_types=1);

namespace Tests\Support;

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
}
