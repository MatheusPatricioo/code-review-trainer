<?php

declare(strict_types=1);

namespace Tests\Unit\Services\PullRequests;

use App\Data\SkillProfile;
use App\Services\PullRequests\WeakAreaDraw;
use Tests\TestCase;

class WeakAreaDrawTest extends TestCase
{
    private const array SECURITY_AND_DATABASE = ['security', 'database'];

    public function test_the_weaker_area_takes_the_bigger_share_of_the_draw(): void
    {
        // In the radar order, database (60, weight 40) takes the first third of the draw and security (20, weight 80) the rest.
        $profile = SkillProfile::fromArray(['security' => 20, 'database' => 60]);

        $this->assertSame(['security'], $this->drawWith(0.6)->draw(self::SECURITY_AND_DATABASE, $profile));
    }

    public function test_the_stronger_area_still_comes_up_in_the_rest_of_the_draw(): void
    {
        $profile = SkillProfile::fromArray(['security' => 20, 'database' => 60]);

        $this->assertSame(['database'], $this->drawWith(0.2)->draw(self::SECURITY_AND_DATABASE, $profile));
    }

    public function test_an_area_without_a_score_enters_the_draw(): void
    {
        // Database without a score weighs 50 and security 70 weighs 30: database takes the first 5/8 of the draw.
        $profile = SkillProfile::fromArray(['security' => 70]);

        $this->assertSame(['database'], $this->drawWith(0.6)->draw(self::SECURITY_AND_DATABASE, $profile));
    }

    public function test_an_area_without_a_score_counts_as_the_middle_score_not_as_zero(): void
    {
        // As a zero, database would weigh 100 and take 10/13 of the draw; as the middle score it stops at 5/8.
        $profile = SkillProfile::fromArray(['security' => 70]);

        $this->assertSame(['security'], $this->drawWith(0.7)->draw(self::SECURITY_AND_DATABASE, $profile));
    }

    public function test_only_areas_with_an_allowed_domain_enter_the_draw(): void
    {
        $profile = SkillProfile::fromArray(['security' => 0, 'database' => 90]);

        $this->assertSame(['database'], $this->drawWith(0.0)->draw(['database'], $profile));
    }

    public function test_the_drawn_area_keeps_only_its_allowed_domains(): void
    {
        // Code design groups design, testing and api_http; testing is not allowed here.
        $profile = SkillProfile::fromArray(['code_design' => 10]);

        $this->assertSame(['design', 'api_http'], $this->drawWith(0.0)->draw(['design', 'api_http'], $profile));
    }

    public function test_without_any_weight_it_keeps_every_allowed_domain(): void
    {
        $profile = SkillProfile::fromArray(['security' => 100, 'database' => 100]);

        $this->assertSame(self::SECURITY_AND_DATABASE, $this->drawWith(0.5)->draw(self::SECURITY_AND_DATABASE, $profile));
    }

    private function drawWith(float $fraction): WeakAreaDraw
    {
        return new WeakAreaDraw(unknownAreaScore: 50, randomFraction: fn (): float => $fraction);
    }
}
