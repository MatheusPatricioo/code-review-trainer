<?php

declare(strict_types=1);

namespace App\Services\Teaching;

use App\Contracts\CodeRunner;
use App\Data\CodeRunResult;
use App\Data\ExerciseCheckResult;
use App\Enums\ExerciseType;
use App\Models\Exercise;
use LogicException;

/**
 * Checks my code in the code-runner, never here: php -l first, then the hidden tests with my code
 * (write_test: my test must fail with the buggy code and pass with the fixed one).
 */
final class ExerciseAnswerChecker
{
    private const int MAX_OUTPUT_CHARACTERS = 2000;

    public function __construct(private readonly CodeRunner $codeRunner) {}

    public function check(Exercise $exercise, string $answer): ExerciseCheckResult
    {
        if (! $exercise->type->isCode()) {
            throw new LogicException("Exercise {$exercise->id} is not a code exercise.");
        }

        $lint = $this->codeRunner->lint($answer);

        if (! $lint->succeeded()) {
            return new ExerciseCheckResult(false, null, 'Erro de sintaxe: corrija antes de rodar os testes.', $this->output($lint));
        }

        return $exercise->type === ExerciseType::WriteTest
            ? $this->checkMyTest($exercise, $answer)
            : $this->checkMyCode($exercise, $answer);
    }

    private function checkMyCode(Exercise $exercise, string $answer): ExerciseCheckResult
    {
        $result = $this->codeRunner->runTests($answer, (string) $exercise->hidden_tests);

        return $result->succeeded()
            ? new ExerciseCheckResult(true, true, 'Testes ocultos: passaram.', $this->output($result))
            : new ExerciseCheckResult(true, false, 'Testes ocultos: falharam.', $this->output($result));
    }

    private function checkMyTest(Exercise $exercise, string $myTest): ExerciseCheckResult
    {
        $withBuggyCode = $this->codeRunner->runTests((string) $exercise->starting_code, $myTest);

        if ($withBuggyCode->succeeded()) {
            return new ExerciseCheckResult(true, false, 'Seu teste passa com o código com bug: ele não pega o problema.', $this->output($withBuggyCode));
        }

        $withFixedCode = $this->codeRunner->runTests((string) $exercise->fixed_code, $myTest);

        return $withFixedCode->succeeded()
            ? new ExerciseCheckResult(true, true, 'Seu teste: falha com o código com bug e passa com o corrigido.', $this->output($withBuggyCode))
            : new ExerciseCheckResult(true, false, 'Seu teste falha também com o código corrigido: ele cobra algo errado.', $this->output($withFixedCode));
    }

    private function output(CodeRunResult $result): string
    {
        $output = $result->timedOut ? 'Passou do tempo máximo.' : trim($result->output."\n".$result->errorOutput);

        return mb_substr($output, 0, self::MAX_OUTPUT_CHARACTERS);
    }
}
