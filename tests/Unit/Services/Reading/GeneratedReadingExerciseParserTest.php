<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Reading;

use App\Data\ReadingExerciseDraft;
use App\Enums\ReadingExerciseType;
use App\Exceptions\InvalidGeneratedContentException;
use App\Services\Reading\GeneratedReadingExerciseParser;
use Tests\Support\ReadingExamples;
use Tests\TestCase;

class GeneratedReadingExerciseParserTest extends TestCase
{
    private GeneratedReadingExerciseParser $parser;

    protected function setUp(): void
    {
        parent::setUp();

        config(['reading.neutral_names' => ['functionA'], 'reading.line_tolerance' => 0]);

        $this->parser = $this->app->make(GeneratedReadingExerciseParser::class);
    }

    public function test_it_counts_the_non_empty_lines(): void
    {
        $draft = $this->parse(ReadingExerciseType::PredictOutput);

        $this->assertSame(8, $draft->lineCount);
    }

    public function test_it_refuses_code_smaller_than_the_stage(): void
    {
        $this->expectException(InvalidGeneratedContentException::class);
        $this->expectExceptionMessage('8 non-empty lines');

        $this->parse(ReadingExerciseType::PredictOutput, stage: 4);
    }

    public function test_it_refuses_code_larger_than_the_stage(): void
    {
        $this->expectException(InvalidGeneratedContentException::class);

        $this->parse(ReadingExerciseType::PredictOutput, stage: 1);
    }

    public function test_it_refuses_a_function_at_the_class_stage(): void
    {
        config(['reading.stages.6.min_lines' => 1]);

        $this->expectException(InvalidGeneratedContentException::class);
        $this->expectExceptionMessage('class');

        $this->parse(ReadingExerciseType::PredictOutput, stage: 6);
    }

    public function test_it_refuses_a_subject_that_the_code_does_not_declare(): void
    {
        $this->expectException(InvalidGeneratedContentException::class);
        $this->expectExceptionMessage('sumEverything');

        $this->parse(ReadingExerciseType::PredictOutput, ['subject_name' => 'sumEverything']);
    }

    public function test_it_finds_the_line_of_the_traced_variable(): void
    {
        $draft = $this->parse(ReadingExerciseType::TraceVariable);

        $this->assertSame(5, $draft->details->line);
        $this->assertSame('total', $draft->details->variable);
        $this->assertSame(2, $draft->details->occurrence);
    }

    public function test_it_writes_the_question_with_the_located_line(): void
    {
        $draft = $this->parse(ReadingExerciseType::CountIterations);

        $this->assertSame('Quantas vezes a linha 5 roda nesta chamada?', $draft->question);
    }

    public function test_it_refuses_a_line_excerpt_that_is_not_in_the_code(): void
    {
        $this->expectException(InvalidGeneratedContentException::class);

        $this->parse(ReadingExerciseType::CountIterations, ['line_excerpt' => '$total *= 2;']);
    }

    public function test_it_refuses_a_line_excerpt_that_appears_more_than_once(): void
    {
        $this->expectException(InvalidGeneratedContentException::class);
        $this->expectExceptionMessage('more than once');

        $this->parse(ReadingExerciseType::WhichBranch, ['branch_excerpts' => ['return', "return 'zero';"]]);
    }

    public function test_it_finds_the_line_of_each_branch(): void
    {
        $draft = $this->parse(ReadingExerciseType::WhichBranch);

        $this->assertSame([4, 6, 8], $draft->details->candidateLines);
    }

    public function test_an_explanation_exercise_gets_a_neutral_name(): void
    {
        $draft = $this->parse(ReadingExerciseType::ExplainFunction);

        $this->assertSame('functionA', $draft->subjectName);
        $this->assertStringContainsString('function functionA(array $numbers)', $draft->code);
        $this->assertStringNotContainsString('sumAll', $draft->code);
    }

    public function test_the_sample_calls_use_the_neutral_name(): void
    {
        $draft = $this->parse(ReadingExerciseType::ExplainFunction);

        $this->assertSame(['functionA([1, 2, 3])', 'functionA([])'], $draft->sampleCalls);
    }

    public function test_a_name_mismatch_exercise_keeps_its_misleading_name(): void
    {
        $draft = $this->parse(ReadingExerciseType::NameMismatch);

        $this->assertSame('averageOf', $draft->subjectName);
        $this->assertSame('O nome averageOf descreve o que o código faz? Se não, o que ele faz de verdade?', $draft->question);
    }

    public function test_a_name_mismatch_exercise_refuses_a_neutral_name(): void
    {
        $this->expectException(InvalidGeneratedContentException::class);

        $this->parse(ReadingExerciseType::NameMismatch, [
            'subject_name' => 'functionA',
            'code' => str_replace('sumAll', 'functionA', ReadingExamples::SUM_CODE),
        ]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function parse(ReadingExerciseType $type, array $overrides = [], int $stage = 2): ReadingExerciseDraft
    {
        return $this->parser->parse(ReadingExamples::specification($type, $stage), ReadingExamples::generated($type, $overrides));
    }
}
