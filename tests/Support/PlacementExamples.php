<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Enums\PlacementStatus;
use App\Models\PlacementTest;

/**
 * Placement tests and LLM answers for the placement tests.
 */
final class PlacementExamples
{
    /**
     * A valid answer of the local extraction task.
     *
     * @return array<string, mixed>
     */
    public static function extractionPayload(): array
    {
        return [
            'technologies' => [['name' => 'PHP', 'years' => 6], ['name' => 'Laravel', 'years' => 5], ['name' => 'Redis', 'years' => null]],
            'declared_level' => 'senior',
            'roles' => ['back-end'],
        ];
    }

    /**
     * A valid answer of the question generation task, with this many questions about the resume.
     *
     * @return array<string, mixed>
     */
    public static function questionsPayload(int $count, int $resumeQuestions, string $format = 'why'): array
    {
        $questions = [];

        for ($position = 1; $position <= $count; $position++) {
            $questions[] = [
                'origin' => $position <= $resumeQuestions ? 'resume' : 'fundamentals',
                'domain' => $position % 2 === 0 ? 'security' : 'database',
                'format' => $format,
                'statement' => "Question {$position}: why does the index matter here?",
                'code' => null,
                'answer_key' => "Answer key {$position}: the query scans the whole table.",
            ];
        }

        return ['questions' => $questions];
    }

    /**
     * @param  list<bool>  $results  one per question, in order
     * @return array<string, mixed>
     */
    public static function evaluationPayload(array $results): array
    {
        return ['evaluations' => array_map(
            fn (bool $correct, int $index): array => ['position' => $index + 1, 'correct' => $correct, 'feedback' => $correct ? 'Certo.' : 'Faltou o ponto principal.'],
            $results,
            array_keys($results),
        )];
    }

    /**
     * A placement whose technical list I already checked.
     *
     * @param  array<string, mixed>  $overrides
     */
    public static function reviewedTest(array $overrides = []): PlacementTest
    {
        return PlacementTest::query()->create([
            'track' => 'main',
            'status' => PlacementStatus::ReviewingTechnologies,
            'technologies' => [['name' => 'PHP', 'years' => 6], ['name' => 'Laravel', 'years' => 5]],
            'declared_level' => 'senior',
            'roles' => ['back-end'],
            ...$overrides,
        ]);
    }
}
