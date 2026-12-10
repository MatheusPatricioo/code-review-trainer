<?php

declare(strict_types=1);

namespace App\UseCases\Teaching;

use App\Enums\ExerciseFormat;
use App\Events\ExerciseAnswered;
use App\Exceptions\ExerciseNotAnswerableException;
use App\Models\Exercise;
use App\Repositories\ExerciseRepository;
use App\Services\Teaching\ParsonsBlocks;

/**
 * Feature 12: the blocks I put in order. Checked in PHP by the order of the true blocks: the blocks rebuild the
 * solution, which already passed the hidden tests when the exercise was made.
 */
final class AnswerBlocksExercise
{
    public function __construct(
        private readonly ParsonsBlocks $parsons,
        private readonly ExerciseRepository $exercises,
    ) {}

    /**
     * @param  list<int>  $pieceIds  the pieces in the order I put them
     */
    public function execute(Exercise $exercise, array $pieceIds): void
    {
        if ($exercise->format !== ExerciseFormat::Blocks || $exercise->isOver()) {
            throw new ExerciseNotAnswerableException("Exercise {$exercise->id} does not take blocks now.");
        }

        $pieces = $this->parsons->pieces((array) $exercise->parsons_blocks, (array) $exercise->parsons_distractors, $exercise->id);
        $sent = array_values(array_filter(array_map(fn (int $id): ?string => $pieces[$id] ?? null, $pieceIds), fn (?string $code): bool => $code !== null));
        $misplaced = $this->parsons->misplacedCount((array) $exercise->parsons_blocks, $sent);

        // How many, never which: the feedback must not solve it for me.
        $feedback = match (true) {
            $misplaced === 0 => 'Ordem certa: todos os blocos estão no lugar.',
            $misplaced === 1 => '1 bloco está fora do lugar.',
            default => "{$misplaced} blocos estão fora do lugar.",
        };

        // Right: the solution itself, with its blank lines.
        $answer = $misplaced === 0 ? (string) $exercise->solution : $this->parsons->codeWith($sent);
        $this->exercises->recordEvaluatedAttempt($exercise, $answer, $misplaced === 0, $feedback, 'php');

        if ($misplaced === 0) {
            ExerciseAnswered::dispatch($exercise->refresh());
        }
    }
}
