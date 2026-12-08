<?php

declare(strict_types=1);

namespace App\Data;

use App\Enums\ReadingExerciseType;

/**
 * What to generate: the type, the construct (a key of config/reading.php) and the stage (size and shape).
 */
final readonly class ReadingExerciseSpecification
{
    public function __construct(
        public ReadingExerciseType $type,
        public string $construct,
        public int $stage,
    ) {}

    /**
     * @return array{min_lines: int, max_lines: int, shape: string, unlocks: list<string>}
     */
    public function stageSettings(): array
    {
        return config("reading.stages.{$this->stage}");
    }

    public function constructDescription(): string
    {
        return (string) config("reading.constructs.{$this->construct}");
    }
}
