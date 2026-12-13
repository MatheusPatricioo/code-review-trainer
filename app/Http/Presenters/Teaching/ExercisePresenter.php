<?php

declare(strict_types=1);

namespace App\Http\Presenters\Teaching;

use App\Data\ExerciseCheckResult;
use App\Enums\ExerciseFormat;
use App\Enums\ExerciseType;
use App\Models\Exercise;
use App\Services\Teaching\GapLines;
use App\Services\Teaching\ParsonsBlocks;
use App\UseCases\Teaching\OpenExerciseHelp;

/**
 * The props of a lesson exercise. The hidden tests never go to the page; the solution only once the exercise is over.
 */
final class ExercisePresenter
{
    public function __construct(
        private readonly ParsonsBlocks $parsons,
        private readonly OpenExerciseHelp $help,
        private readonly GapLines $gaps,
    ) {}

    /**
     * @param  string|null  $checkedAnswer  the code I just sent to "Rodar checagem", kept in the editor
     * @return array<string, mixed>
     */
    public function present(Exercise $exercise, ?ExerciseCheckResult $checkResult, ?string $checkedAnswer): array
    {
        $lesson = $exercise->lesson;
        $isWriteTest = $exercise->type === ExerciseType::WriteTest;
        $over = $exercise->isOver();
        $failedOutput = is_array($exercise->check_result) ? (string) ($exercise->check_result['output'] ?? '') : '';

        return [
            'lesson' => ['domain' => $lesson->domain, 'topic' => $lesson->topic],
            'exercise' => [
                'position' => $exercise->position,
                'perRound' => (int) config('teaching.exercises_per_round'),
                'difficulty' => $exercise->difficulty,
                'attempts' => $exercise->attempts,
                'maxAttempts' => $exercise->format === ExerciseFormat::Blocks ? null : (int) config('teaching.max_attempts'),
                'attemptsLeft' => $exercise->attemptsLeft(),
                'kind' => match (true) {
                    $isWriteTest => 'write_test',
                    $exercise->type->isCode() => 'code',
                    default => 'text',
                },
                'statement' => $exercise->statement,
                'readingCode' => $exercise->type === ExerciseType::Reading ? $exercise->readingExercise?->code : null,
                'callExpression' => $exercise->type === ExerciseType::Reading ? $exercise->readingExercise?->call_expression : null,
                // Write a test: the buggy code is shown apart and the editor starts empty. Scaffolded formats show it to consult.
                'buggyCode' => $isWriteTest || ($exercise->format !== null && $exercise->format !== ExerciseFormat::Free) ? $exercise->starting_code : null,
                'format' => $this->format($exercise),
                'parsons' => $exercise->format === ExerciseFormat::Blocks ? $this->parsonsPieces($exercise) : null,
                // The gap lines themselves never go to the page: only the code around them.
                'gaps' => $exercise->format === ExerciseFormat::Gaps ? [
                    'template' => $this->gaps->template((string) $exercise->solution, (array) $exercise->gap_lines),
                    'written' => $this->gaps->writtenLines($checkedAnswer ?? $exercise->answer, (string) $exercise->solution, (array) $exercise->gap_lines),
                ] : null,
                'help' => $exercise->format === ExerciseFormat::Blocks ? [
                    'step' => $exercise->help_step,
                    'canOpenNext' => $this->help->canOpenNext($exercise),
                    'nextCost' => $this->help->nextCost($exercise),
                    'spent' => $exercise->help_xp_spent,
                    'hint' => $exercise->help_step >= 1 ? $exercise->hint : null,
                    'everyWrongAnswers' => (int) config('teaching.help_every_wrong_answers'),
                ] : null,
                'draft' => $checkedAnswer ?? $exercise->answer ?? $this->startingDraft($exercise),
                'answerStatus' => $exercise->answer_status?->value,
                'isCorrect' => $exercise->is_correct,
                'feedback' => $exercise->feedback,
                'evaluationError' => $exercise->evaluation_error,
                'failureOutput' => $exercise->is_correct === false && $failedOutput !== '' ? $failedOutput : null,
                'over' => $over,
            ],
            'checkResult' => $checkResult === null || $over ? null : [
                'passed' => $checkResult->passed(),
                'syntaxOk' => $checkResult->syntaxOk,
                'message' => $checkResult->message,
                'output' => $checkResult->output,
            ],
            'solution' => $over ? $this->solution($exercise) : null,
            'urls' => [
                'lesson' => route('lessons.show', $lesson),
                'check' => route('exercises.check', $exercise),
                'answer' => route('exercises.answer', $exercise),
                'evaluateAgain' => route('exercises.evaluate-again', $exercise),
                'help' => route('exercises.help', $exercise),
                'easierFormat' => route('exercises.easier-format', $exercise),
            ],
        ];
    }

    /**
     * What the editor opens with: the skeleton in that format, the starting code to fix or complete, or nothing.
     */
    private function startingDraft(Exercise $exercise): string
    {
        return match (true) {
            $exercise->format === ExerciseFormat::Skeleton => (string) $exercise->skeleton_code,
            $exercise->type->isCode() && $exercise->type !== ExerciseType::WriteTest => (string) $exercise->starting_code,
            default => '',
        };
    }

    /**
     * The format of a code exercise, with its one-sentence instruction and why it changed (never silently).
     *
     * @return array{value: string, label: string, instruction: string, reason: string|null, easierOffer: string|null}|null
     */
    private function format(Exercise $exercise): ?array
    {
        if ($exercise->format === null) {
            return null;
        }

        $falseBlocks = $exercise->help_step >= 2 ? 0 : count((array) $exercise->parsons_distractors);

        return [
            'value' => $exercise->format->value,
            'label' => $exercise->format->label(),
            'instruction' => match ($exercise->format) {
                ExerciseFormat::Blocks => 'Coloque os blocos na ordem certa.'.match ($falseBlocks) {
                    0 => '',
                    1 => ' 1 bloco não faz parte da solução.',
                    default => " {$falseBlocks} blocos não fazem parte da solução.",
                },
                ExerciseFormat::Gaps => count((array) $exercise->gap_lines) === 1 ? 'Escreva a linha que falta.' : 'Escreva as '.count((array) $exercise->gap_lines).' linhas que faltam.',
                ExerciseFormat::Skeleton => 'Escreva o corpo. A assinatura e a estrutura já estão prontas.',
                ExerciseFormat::Free => $exercise->type === ExerciseType::WriteTest ? 'Escreva o teste completo.' : 'Escreva a solução completa.',
            },
            'reason' => $exercise->format_reason,
            // The offer of an easier format, before the first attempt: "Quer tentar com blocos primeiro?"
            'easierOffer' => $exercise->easier_format_offered && $exercise->attempts === 0 && $exercise->format->easier() !== null
                ? $exercise->format->easier()->label()
                : null,
        ];
    }

    /**
     * The pieces, mixed, by id. From the second help step on, the false blocks are gone and the first block is locked.
     *
     * @return array{pieces: list<array{id: int, code: string}>, lockedFirstId: int|null}
     */
    private function parsonsPieces(Exercise $exercise): array
    {
        $blocks = (array) $exercise->parsons_blocks;
        $falseBlocks = array_column((array) $exercise->parsons_distractors, 'code');
        $pieces = [];

        foreach ($this->parsons->pieces($blocks, (array) $exercise->parsons_distractors, $exercise->id) as $id => $code) {
            $isFalse = in_array($code, $falseBlocks, true) && ! in_array($code, $blocks, true);

            if (! ($isFalse && $exercise->help_step >= 2)) {
                $pieces[] = ['id' => $id, 'code' => $code];
            }
        }

        $first = array_values(array_filter($pieces, fn (array $piece): bool => $piece['code'] === ($blocks[0] ?? null)))[0] ?? null;

        return ['pieces' => $pieces, 'lockedFirstId' => $exercise->help_step >= 2 ? $first['id'] ?? null : null];
    }

    /**
     * @return array{expectedAnswer: string|null, text: string|null, code: string|null, fixedCode: string|null}
     */
    private function solution(Exercise $exercise): array
    {
        return [
            'expectedAnswer' => $exercise->type === ExerciseType::Reading ? $exercise->readingExercise?->expected_answer : null,
            'text' => $exercise->type === ExerciseType::Concept ? $exercise->solution : null,
            'code' => $exercise->type->isCode() ? $exercise->solution : null,
            'fixedCode' => $exercise->type === ExerciseType::WriteTest ? $exercise->fixed_code : null,
        ];
    }
}
