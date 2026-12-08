<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\ReadingExerciseType;
use Tests\TestCase;

class ReadingConfigTest extends TestCase
{
    public function test_it_has_the_constructs_of_the_spec_in_order(): void
    {
        $this->assertSame(
            ['conditionals', 'loops_and_arrays', 'array_functions', 'recursion', 'closures_and_scope', 'exceptions', 'references', 'job_retries'],
            array_keys(config('reading.constructs')),
        );
    }

    public function test_every_configured_type_exists(): void
    {
        foreach (config('reading.types') as $type) {
            $this->assertNotNull(ReadingExerciseType::tryFrom($type), "Unknown reading exercise type {$type}.");
        }
    }

    public function test_every_stage_unlocks_only_known_constructs(): void
    {
        foreach (config('reading.stages') as $number => $stage) {
            foreach ($stage['unlocks'] as $construct) {
                $this->assertArrayHasKey($construct, config('reading.constructs'), "Stage {$number} unlocks an unknown construct.");
            }
        }
    }

    public function test_every_construct_is_unlocked_by_some_stage(): void
    {
        $unlocked = array_merge(...array_column(config('reading.stages'), 'unlocks'));

        $this->assertEqualsCanonicalizing(array_keys(config('reading.constructs')), $unlocked);
    }

    public function test_the_code_grows_from_one_stage_to_the_next(): void
    {
        $maxLines = array_column(config('reading.stages'), 'max_lines');

        $this->assertSame($maxLines, array_values(array_unique($maxLines)));
        $this->assertSame($maxLines, collect($maxLines)->sort()->values()->all());
    }

    public function test_the_last_stage_reads_small_classes(): void
    {
        $stages = config('reading.stages');

        $this->assertSame('class', end($stages)['shape']);
    }
}
