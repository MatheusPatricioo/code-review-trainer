<?php

declare(strict_types=1);

namespace Tests\Unit\Enums;

use App\Enums\Level;
use PHPUnit\Framework\TestCase;

class LevelTest extends TestCase
{
    public function test_dev_1_pull_requests_touch_one_or_two_files_with_one_main_problem(): void
    {
        $this->assertStringContainsString('1 to 2 files', Level::Dev1->generationGuidelines());
        $this->assertStringContainsString('one main problem', Level::Dev1->generationGuidelines());
    }

    public function test_dev_2_pull_requests_may_touch_several_files_with_more_than_one_problem(): void
    {
        $this->assertStringContainsString('several files', Level::Dev2->generationGuidelines());
        $this->assertStringContainsString('more than one problem', Level::Dev2->generationGuidelines());
    }

    public function test_dev_3_pull_requests_focus_on_deep_knowledge(): void
    {
        $this->assertStringContainsString('deep knowledge', Level::Dev3->generationGuidelines());
    }

    public function test_only_dev_3_expects_deep_dive_concepts(): void
    {
        $this->assertTrue(Level::Dev3->expectsDeepDive());
        $this->assertFalse(Level::Dev2->expectsDeepDive());
    }
}
