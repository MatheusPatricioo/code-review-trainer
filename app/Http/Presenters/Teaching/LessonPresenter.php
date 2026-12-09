<?php

declare(strict_types=1);

namespace App\Http\Presenters\Teaching;

use App\Enums\LessonRoundState;
use App\Enums\LessonStatus;
use App\Models\Exercise;
use App\Models\Lesson;
use App\Models\MistakeSummary;

/**
 * The props of a lesson (spec, section 7): the mistake summary first, then the explanation, the exercises one at a time
 * and the final pull request. "preparing" names the step a model is still writing, so the page polls until it is there.
 */
final class LessonPresenter
{
    /**
     * @return array<string, mixed>
     */
    public function present(Lesson $lesson, ?MistakeSummary $summary, int $readyExercises, ?Exercise $currentExercise, LessonRoundState $roundState): array
    {
        $perRound = (int) config('teaching.exercises_per_round');
        $explained = $summary !== null && $lesson->isCurrentRoundExplained();
        $finalPullRequest = $lesson->currentFinalPullRequest();

        return [
            'lesson' => [
                'domain' => $lesson->domain,
                'topic' => $lesson->topic,
                'difficulty' => $lesson->difficulty,
                'round' => $lesson->round,
                'status' => $lesson->status->value,
                'masteredOn' => $lesson->mastered_at?->format('d/m/Y'),
            ],
            'preparing' => $this->preparing($lesson, $summary, $readyExercises, $perRound),
            'preparationError' => $lesson->preparation_error,
            'summary' => $summary === null ? null : MistakeSummaryPresenter::parts($summary),
            'explanation' => ! $explained ? null : [
                'messages' => $lesson->explanationMessages(),
                'reinforcement' => $lesson->round > 1 && $lesson->reinforcementMessages() !== [] ? $lesson->reinforcementMessages() : null,
            ],
            'exercises' => [
                'ready' => $readyExercises,
                'perRound' => $perRound,
                'current' => ! $explained || $currentExercise === null ? null : [
                    'position' => $currentExercise->position,
                    'url' => route('exercises.show', $currentExercise),
                ],
            ],
            'roundState' => $explained ? $roundState->value : LessonRoundState::Practicing->value,
            'finalPullRequestUrl' => $finalPullRequest === null ? null : route('pull-requests.show', $finalPullRequest),
            'urls' => [
                'prepareAgain' => route('lessons.prepare-again', $lesson),
                'finalPullRequest' => route('lessons.final-pull-request', $lesson),
                'nextRound' => route('lessons.next-round', $lesson),
                'nextPullRequest' => route('pull-requests.store'),
            ],
        ];
    }

    private function preparing(Lesson $lesson, ?MistakeSummary $summary, int $readyExercises, int $perRound): ?string
    {
        if ($lesson->status !== LessonStatus::InProgress || $lesson->preparation_error !== null) {
            return null;
        }

        return match (true) {
            $summary === null => 'summary',
            ! $lesson->isCurrentRoundExplained() => 'explanation',
            $readyExercises < $perRound => 'exercises',
            default => null,
        };
    }
}
