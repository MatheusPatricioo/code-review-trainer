<?php

declare(strict_types=1);

namespace App\Http\Presenters\Reading;

use App\Data\ReadingExamStatus;
use App\Data\ReadingPromotionReport;
use App\Enums\ExamAvailability;
use App\Enums\ReadingExerciseType;
use App\Models\ReadingExamAttempt;
use App\Models\ReadingLevelPassage;

/**
 * The props of the reading page: how I am doing, the exercise types, the criteria to pass to Dev 1 and the reading exam.
 * The criteria are checked in PHP; the page only shows them.
 */
final class ReadingIndexPresenter
{
    /**
     * @param  array{answered: int, correct: int}  $scoreSummary
     * @return array<string, mixed>
     */
    public function present(
        array $scoreSummary,
        int $stage,
        ReadingPromotionReport $promotion,
        ?ReadingLevelPassage $passage,
        ReadingExamStatus $examStatus,
        ?ReadingExamAttempt $examInProgress,
    ): array {
        return [
            'summary' => ['stage' => $stage, 'correct' => $scoreSummary['correct'], 'answered' => $scoreSummary['answered']],
            'types' => array_map(fn (ReadingExerciseType $type): array => ['value' => $type->value, 'label' => $type->label()], ReadingExerciseType::cases()),
            'warmUpSize' => (int) config('reading.warm_up_size'),
            'passedOn' => $passage?->created_at->format('d/m/Y'),
            'criteria' => $this->criteria($promotion),
            'exam' => $this->exam($examStatus, $examInProgress),
            'urls' => [
                'newExercise' => route('reading.store'),
                'warmUp' => route('reading.warm-up'),
                'pullRequests' => route('pull-requests.index'),
            ],
        ];
    }

    /**
     * @return list<array{label: string, detail: string, met: bool}>
     */
    private function criteria(ReadingPromotionReport $promotion): array
    {
        $criteria = config('reading.promotion');

        return [
            [
                'label' => "Acerto nos últimos {$criteria['recent_window']}",
                'detail' => sprintf(
                    '%s de acerto · %d de %d exercícios feitos · mínimo %s',
                    $this->percent($promotion->recentAccuracy),
                    $promotion->recentCount,
                    $criteria['recent_window'],
                    $this->percent((float) $criteria['min_recent_accuracy']),
                ),
                'met' => $promotion->recentAccuracyMet,
            ],
            [
                'label' => 'Nenhuma construção abaixo de '.$this->percent((float) $criteria['min_construct_accuracy']),
                'detail' => $promotion->weakConstructs === [] ? '' : 'reforçar: '.implode(', ', $promotion->weakConstructs),
                'met' => $promotion->constructsMet,
            ],
            [
                'label' => "Média nas últimas {$criteria['explanation_window']} explicações",
                'detail' => sprintf(
                    'média %s · %d de %d explicações feitas · mínimo %s',
                    $promotion->explanationAverage === null ? '—' : $this->decimal($promotion->explanationAverage),
                    $promotion->explanationCount,
                    $criteria['explanation_window'],
                    $this->decimal((float) $criteria['min_explanation_score']),
                ),
                'met' => $promotion->explanationsMet,
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function exam(ReadingExamStatus $status, ?ReadingExamAttempt $inProgress): array
    {
        $state = match (true) {
            $inProgress !== null => 'in_progress',
            $status->availability === ExamAvailability::Locked => 'locked',
            $status->availability->isUnlocked() => 'unlocked',
            default => 'early',
        };

        return [
            'state' => $state,
            'continueUrl' => $inProgress === null ? null : route('reading.exams.show', $inProgress),
            'startUrl' => route('reading.exams.store'),
            'reinforcementRule' => sprintf(
                'Em cada construção que reprovou, acerte %d dos últimos %d exercícios.',
                (int) config('reading.reinforcement.min_correct'),
                (int) config('reading.reinforcement.window'),
            ),
            'reinforcements' => array_map(fn (string $construct, int $missing): array => [
                'construct' => $construct,
                'label' => (string) config('reading.constructs.'.$construct, $construct),
                'missing' => $missing,
            ], array_keys($status->pendingConstructs), array_values($status->pendingConstructs)),
        ];
    }

    private function percent(float $rate): string
    {
        return number_format($rate * 100, 0).'%';
    }

    private function decimal(float $value): string
    {
        return number_format($value, 1, ',', '');
    }
}
