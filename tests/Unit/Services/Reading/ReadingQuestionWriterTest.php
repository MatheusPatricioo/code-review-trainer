<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Reading;

use App\Data\ReadingQuestionDetails;
use App\Enums\ReadingExerciseType;
use App\Services\Reading\ReadingQuestionWriter;
use PHPUnit\Framework\TestCase;

class ReadingQuestionWriterTest extends TestCase
{
    private ReadingQuestionWriter $writer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->writer = new ReadingQuestionWriter;
    }

    public function test_it_asks_what_the_call_returns(): void
    {
        $this->assertSame('O que esta chamada retorna?', $this->writer->write(ReadingExerciseType::PredictOutput, new ReadingQuestionDetails, 'sumAll'));
    }

    public function test_it_asks_the_value_of_a_variable_after_a_given_run_of_a_line(): void
    {
        $question = $this->writer->write(ReadingExerciseType::TraceVariable, new ReadingQuestionDetails(variable: 'total', line: 5, occurrence: 3), 'sumAll');

        $this->assertSame('Qual o valor de $total logo depois da linha 5 rodar pela 3ª vez?', $question);
    }

    public function test_it_asks_how_many_times_a_line_runs(): void
    {
        $question = $this->writer->write(ReadingExerciseType::CountIterations, new ReadingQuestionDetails(line: 5), 'sumAll');

        $this->assertSame('Quantas vezes a linha 5 roda nesta chamada?', $question);
    }

    public function test_it_asks_which_of_the_candidate_lines_runs(): void
    {
        $question = $this->writer->write(ReadingExerciseType::WhichBranch, new ReadingQuestionDetails(candidateLines: [4, 6, 8]), 'classify');

        $this->assertSame('Nesta chamada, qual destas linhas é executada: 4, 6 ou 8?', $question);
    }

    public function test_it_asks_to_explain_the_function_by_its_neutral_name(): void
    {
        $question = $this->writer->write(ReadingExerciseType::ExplainFunction, new ReadingQuestionDetails, 'functionA');

        $this->assertSame('Explique com suas palavras o que functionA faz.', $question);
    }

    public function test_it_asks_whether_the_name_describes_the_function(): void
    {
        $question = $this->writer->write(ReadingExerciseType::NameMismatch, new ReadingQuestionDetails, 'calculateTotal');

        $this->assertSame('O nome calculateTotal descreve o que o código faz? Se não, o que ele faz de verdade?', $question);
    }
}
