<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Challenges;

use App\Enums\Level;
use App\Enums\TrainingFormat;
use App\Services\Challenges\TrainingFormatDraw;
use PHPUnit\Framework\TestCase;

class TrainingFormatDrawTest extends TestCase
{
    /** @var array<string, array<string, int>> */
    private array $proportions = [
        'ai_fundamentals' => ['concept' => 50, 'scenario' => 30, 'pull_request' => 20],
        'ai_applied' => ['concept' => 20, 'scenario' => 30, 'pull_request' => 50],
    ];

    public function test_the_main_track_always_trains_with_pull_requests(): void
    {
        $this->assertSame(TrainingFormat::PullRequest, $this->drawWith(0.0)->for(Level::Dev2));
    }

    public function test_the_lowest_draw_gives_the_first_format(): void
    {
        $this->assertSame(TrainingFormat::Concept, $this->drawWith(0.0)->for(Level::AiFundamentals));
    }

    public function test_a_draw_inside_the_second_share_gives_the_second_format(): void
    {
        $this->assertSame(TrainingFormat::Scenario, $this->drawWith(0.5)->for(Level::AiFundamentals));
    }

    public function test_the_highest_draw_gives_the_last_format(): void
    {
        $this->assertSame(TrainingFormat::PullRequest, $this->drawWith(0.99)->for(Level::AiFundamentals));
    }

    public function test_each_level_uses_its_own_proportions(): void
    {
        $this->assertSame(TrainingFormat::PullRequest, $this->drawWith(0.5)->for(Level::AiApplied));
    }

    public function test_a_level_without_proportions_trains_with_pull_requests(): void
    {
        $this->assertSame(TrainingFormat::PullRequest, $this->drawWith(0.0)->for(Level::AiArchitecture));
    }

    public function test_the_proportions_are_respected_over_many_draws(): void
    {
        $draws = array_map(fn (int $step): TrainingFormat => $this->drawWith($step / 100)->for(Level::AiFundamentals), range(0, 99));

        $counts = array_count_values(array_map(fn (TrainingFormat $format): string => $format->value, $draws));
        $this->assertSame(['concept' => 50, 'scenario' => 30, 'pull_request' => 20], $counts);
    }

    private function drawWith(float $fraction): TrainingFormatDraw
    {
        return new TrainingFormatDraw($this->proportions, fn (): float => $fraction);
    }
}
