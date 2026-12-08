<?php

declare(strict_types=1);

namespace App\Services\Reading;

use App\Data\GeneratedReadingExercise;
use App\Data\ReadingExerciseDraft;
use App\Data\ReadingExerciseSpecification;
use App\Data\ReadingQuestionDetails;
use App\Enums\ReadingExerciseType;
use App\Exceptions\InvalidGeneratedContentException;
use App\Services\PullRequests\CodeExcerptLocator;
use Illuminate\Support\Arr;

/**
 * Checks the generated exercise in PHP (size, shape, name) and turns the quoted excerpts into line numbers.
 */
final class GeneratedReadingExerciseParser
{
    public function __construct(
        private readonly CodeExcerptLocator $excerptLocator,
        private readonly IdentifierRenamer $renamer,
        private readonly ReadingQuestionWriter $questionWriter,
    ) {}

    public function parse(ReadingExerciseSpecification $specification, GeneratedReadingExercise $generated): ReadingExerciseDraft
    {
        $type = $specification->type;
        $code = (string) preg_replace('/^\s*<\?php\s*/', '', $generated->code);

        $this->checkSize($specification, $code);
        $this->checkShape($specification, $code);

        if (! $this->renamer->declares($code, $generated->subjectName)) {
            throw new InvalidGeneratedContentException("The code does not declare \"{$generated->subjectName}\".");
        }

        $subjectName = $generated->subjectName;
        $callExpression = $generated->callExpression;
        $sampleCalls = $generated->sampleCalls;
        $neutralNames = config('reading.neutral_names');

        if ($type->needsNeutralName()) {
            $subjectName = (string) Arr::random($neutralNames);
            $code = $this->renamer->rename($code, $generated->subjectName, $subjectName);
            $callExpression = $callExpression === null ? null : $this->renamer->rename($callExpression, $generated->subjectName, $subjectName);
            $sampleCalls = array_map(fn (string $call): string => $this->renamer->rename($call, $generated->subjectName, $subjectName), $sampleCalls);
        }

        if ($type->needsMisleadingName() && in_array($subjectName, $neutralNames, true)) {
            throw new InvalidGeneratedContentException("A name_mismatch exercise needs a misleading name, not \"{$subjectName}\".");
        }

        $details = $this->details($type, $generated, $code);

        return new ReadingExerciseDraft(
            $code,
            $subjectName,
            $this->countLines($code),
            $callExpression,
            $details,
            $this->questionWriter->write($type, $details, $subjectName),
            $generated->referenceDescription,
            $sampleCalls,
        );
    }

    private function details(ReadingExerciseType $type, GeneratedReadingExercise $generated, string $code): ReadingQuestionDetails
    {
        return match ($type) {
            ReadingExerciseType::TraceVariable => new ReadingQuestionDetails(
                variable: ltrim((string) $generated->variable, '$'),
                line: $this->lineOf($code, (string) $generated->lineExcerpt),
                occurrence: $generated->occurrence,
            ),
            ReadingExerciseType::CountIterations => new ReadingQuestionDetails(line: $this->lineOf($code, (string) $generated->lineExcerpt)),
            ReadingExerciseType::WhichBranch => new ReadingQuestionDetails(candidateLines: $this->branchLines($code, $generated->branchExcerpts)),
            default => new ReadingQuestionDetails,
        };
    }

    /**
     * @param  list<string>  $excerpts
     * @return list<int>
     */
    private function branchLines(string $code, array $excerpts): array
    {
        $lines = array_map(fn (string $excerpt): int => $this->lineOf($code, $excerpt), $excerpts);

        if (count(array_unique($lines)) !== count($lines)) {
            throw new InvalidGeneratedContentException('Two branch excerpts point at the same line.');
        }

        sort($lines);

        return $lines;
    }

    /**
     * The line of an excerpt that must appear exactly once in the code.
     */
    private function lineOf(string $code, string $excerpt): int
    {
        $found = $this->excerptLocator->locate($code, $excerpt);

        if ($found === null) {
            throw new InvalidGeneratedContentException("The excerpt \"{$excerpt}\" is not in the code.");
        }

        $codeLines = explode("\n", $code);
        $restOfCode = implode("\n", [...array_fill(0, $found->end, ''), ...array_slice($codeLines, $found->end)]);

        if ($this->excerptLocator->locate($restOfCode, $excerpt) !== null) {
            throw new InvalidGeneratedContentException("The excerpt \"{$excerpt}\" appears more than once in the code.");
        }

        return $found->start;
    }

    private function checkSize(ReadingExerciseSpecification $specification, string $code): void
    {
        $stage = $specification->stageSettings();
        $tolerance = (int) config('reading.line_tolerance');
        $lineCount = $this->countLines($code);

        if ($lineCount < $stage['min_lines'] - $tolerance || $lineCount > $stage['max_lines'] + $tolerance) {
            throw new InvalidGeneratedContentException(
                "The code has {$lineCount} non-empty lines; stage {$specification->stage} asks for {$stage['min_lines']} to {$stage['max_lines']}.",
            );
        }
    }

    private function checkShape(ReadingExerciseSpecification $specification, string $code): void
    {
        $isClass = preg_match('/^\s*(final\s+|abstract\s+|readonly\s+)*class\s+\w+/m', $code) === 1;

        if ($specification->stageSettings()['shape'] === 'class' && ! $isClass) {
            throw new InvalidGeneratedContentException("Stage {$specification->stage} asks for a class.");
        }
    }

    private function countLines(string $code): int
    {
        return count(array_filter(explode("\n", $code), fn (string $line): bool => trim($line) !== ''));
    }
}
