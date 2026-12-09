<?php

declare(strict_types=1);

namespace App\Http\Presenters\Reading;

use App\Enums\LevelExamStatus;
use App\Models\ReadingExamAttempt;
use App\Models\ReadingExamItem;

/**
 * The props of the reading level exam: the progress while it runs, the grade once it is over.
 */
final class ReadingExamPresenter
{
    /**
     * @return array<string, mixed>
     */
    public function present(ReadingExamAttempt $attempt): array
    {
        $attempt->load('items.exercise.attempt');
        $answered = $attempt->items->filter(fn (ReadingExamItem $item): bool => $item->exercise?->attempt !== null)->count();
        $nextItem = $attempt->items->first(fn (ReadingExamItem $item): bool => $item->exercise?->attempt === null);
        $minimums = config('reading.exam');

        return [
            'answered' => $answered,
            'total' => $attempt->items->count(),
            // Null while the next exercise is still being generated: the page polls until it is there.
            'nextExerciseUrl' => $attempt->isFinished() || $nextItem?->exercise === null ? null : route('reading.show', $nextItem->exercise),
            'result' => ! $attempt->isFinished() ? null : [
                'passed' => $attempt->status === LevelExamStatus::Passed,
                'totalAccuracy' => $this->percent($attempt->total_accuracy),
                'minTotalAccuracy' => $this->percent((float) $minimums['min_total_accuracy']),
                'adaptiveAccuracy' => $this->percent($attempt->adaptive_accuracy),
                'minAdaptiveAccuracy' => $this->percent((float) $minimums['min_adaptive_accuracy']),
                'failedConstructs' => array_map(fn (string $construct): string => (string) config('reading.constructs.'.$construct, $construct), $attempt->failed_constructs ?? []),
            ],
            'urls' => [
                'pullRequests' => route('pull-requests.store'),
                'reading' => route('reading.index'),
            ],
        ];
    }

    private function percent(?float $rate): string
    {
        return $rate === null ? '—' : number_format($rate * 100, 0).'%';
    }
}
