<?php

declare(strict_types=1);

namespace Tests\Unit\Services\TrainingCodebase;

use App\Enums\Level;
use App\Services\TrainingCodebase\PullRequestScopeDraw;
use PHPUnit\Framework\TestCase;

class PullRequestScopeDrawTest extends TestCase
{
    private const array SHARE_BY_LEVEL = ['dev_1' => 0.2, 'dev_2' => 0.6];

    private const array MODULES_BY_DOMAIN = ['database' => ['Orders', 'Inventory']];

    public function test_a_draw_below_the_share_of_the_level_goes_to_the_training_codebase(): void
    {
        $draw = new PullRequestScopeDraw(self::SHARE_BY_LEVEL, self::MODULES_BY_DOMAIN, fn (): float => 0.5);

        $this->assertSame(['Orders', 'Inventory'], $draw->modulesFor(Level::Dev2, 'database'));
    }

    public function test_a_draw_at_or_above_the_share_of_the_level_stays_isolated(): void
    {
        $draw = new PullRequestScopeDraw(self::SHARE_BY_LEVEL, self::MODULES_BY_DOMAIN, fn (): float => 0.2);

        $this->assertNull($draw->modulesFor(Level::Dev1, 'database'));
    }

    public function test_a_domain_without_modules_in_the_project_stays_isolated(): void
    {
        $draw = new PullRequestScopeDraw(self::SHARE_BY_LEVEL, self::MODULES_BY_DOMAIN, fn (): float => 0.0);

        $this->assertNull($draw->modulesFor(Level::Dev2, 'ci_cd'));
    }

    public function test_a_level_without_a_share_stays_isolated(): void
    {
        $draw = new PullRequestScopeDraw(self::SHARE_BY_LEVEL, self::MODULES_BY_DOMAIN, fn (): float => 0.0);

        $this->assertNull($draw->modulesFor(Level::AiApplied, 'database'));
    }
}
