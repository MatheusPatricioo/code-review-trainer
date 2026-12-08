<?php

declare(strict_types=1);

namespace App\Services\Reading;

use App\Data\ReadingQuestionDetails;
use App\Enums\ReadingExerciseType;

/**
 * Writes the question shown to me, in Portuguese, from what PHP located in the code (never from the LLM).
 */
final class ReadingQuestionWriter
{
    public function write(ReadingExerciseType $type, ReadingQuestionDetails $details, string $subjectName): string
    {
        return match ($type) {
            ReadingExerciseType::PredictOutput => 'O que esta chamada retorna?',
            ReadingExerciseType::TraceVariable => "Qual o valor de \${$details->variable} logo depois da linha {$details->line} rodar pela {$details->occurrence}ª vez?",
            ReadingExerciseType::CountIterations => "Quantas vezes a linha {$details->line} roda nesta chamada?",
            ReadingExerciseType::WhichBranch => 'Nesta chamada, qual destas linhas é executada: '.$this->listLines($details->candidateLines).'?',
            ReadingExerciseType::ExplainFunction => "Explique com suas palavras o que {$subjectName} faz.",
            ReadingExerciseType::NameMismatch => "O nome {$subjectName} descreve o que o código faz? Se não, o que ele faz de verdade?",
        };
    }

    /**
     * @param  list<int>  $lines
     */
    private function listLines(array $lines): string
    {
        $last = array_pop($lines);

        return $lines === [] ? (string) $last : implode(', ', $lines).' ou '.$last;
    }
}
