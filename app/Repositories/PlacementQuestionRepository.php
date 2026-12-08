<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\Level;
use App\Enums\QuestionFormat;
use App\Enums\QuestionOrigin;
use App\Models\PlacementQuestion;
use App\Models\PlacementTest;

final class PlacementQuestionRepository
{
    /**
     * @return list<PlacementQuestion>
     */
    public function ofRound(PlacementTest $test, int $round): array
    {
        return PlacementQuestion::query()
            ->where('placement_test_id', $test->id)
            ->where('round', $round)
            ->orderBy('position')
            ->get()
            ->all();
    }

    /**
     * @return list<PlacementQuestion>
     */
    public function evaluated(PlacementTest $test): array
    {
        return PlacementQuestion::query()
            ->where('placement_test_id', $test->id)
            ->whereNotNull('is_correct')
            ->orderBy('round')
            ->orderBy('position')
            ->get()
            ->all();
    }

    /**
     * @param  array{domain: string, origin: string, format: string, statement: string, code: string|null, answer_key: string}  $question
     */
    public function create(PlacementTest $test, int $round, int $position, Level $level, array $question): PlacementQuestion
    {
        return PlacementQuestion::query()->create([
            'placement_test_id' => $test->id,
            'round' => $round,
            'position' => $position,
            'level' => $level,
            'domain' => $question['domain'],
            'origin' => QuestionOrigin::from($question['origin']),
            'format' => QuestionFormat::from($question['format']),
            'statement' => $question['statement'],
            'code' => $question['code'],
            'answer_key' => $question['answer_key'],
        ]);
    }

    public function saveAnswer(PlacementQuestion $question, string $answer): void
    {
        $question->update(['answer' => $answer]);
    }

    public function saveEvaluation(PlacementQuestion $question, bool $isCorrect, string $feedback, string $evaluatedBy): void
    {
        $question->update(['is_correct' => $isCorrect, 'feedback' => $feedback, 'evaluated_by' => $evaluatedBy]);
    }
}
