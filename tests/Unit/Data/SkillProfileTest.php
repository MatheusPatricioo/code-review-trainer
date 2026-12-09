<?php

declare(strict_types=1);

namespace Tests\Unit\Data;

use App\Data\SkillProfile;
use App\Enums\SkillArea;
use Tests\TestCase;

class SkillProfileTest extends TestCase
{
    public function test_the_strongest_area_has_the_highest_value(): void
    {
        $this->assertSame(SkillArea::Security, $this->profile(['database' => 60, 'security' => 90])->strongest());
    }

    public function test_the_weakest_area_has_the_lowest_value(): void
    {
        $this->assertSame(SkillArea::Database, $this->profile(['database' => 60, 'security' => 90])->weakest());
    }

    public function test_areas_without_value_are_not_the_weakest(): void
    {
        $this->assertSame(SkillArea::Security, $this->profile(['security' => 90])->weakest());
    }

    public function test_without_values_there_is_no_strongest_area(): void
    {
        $this->assertNull($this->profile([])->strongest());
    }

    public function test_a_tie_keeps_the_first_area_of_the_radar(): void
    {
        $this->assertSame(SkillArea::Database, $this->profile(['database' => 70, 'security' => 70])->strongest());
    }

    public function test_the_most_improved_area_grew_the_most(): void
    {
        $earlier = $this->profile(['database' => 40, 'security' => 70]);
        $now = $this->profile(['database' => 70, 'security' => 80]);

        $this->assertEquals(['area' => SkillArea::Database, 'gain' => 30], $now->mostImprovedSince($earlier));
    }

    public function test_an_area_without_an_earlier_value_does_not_count_as_improved(): void
    {
        $earlier = $this->profile(['security' => 70]);
        $now = $this->profile(['database' => 90, 'security' => 75]);

        $this->assertEquals(['area' => SkillArea::Security, 'gain' => 5], $now->mostImprovedSince($earlier));
    }

    public function test_without_growth_nothing_improved(): void
    {
        $this->assertNull($this->profile(['security' => 60])->mostImprovedSince($this->profile(['security' => 70])));
    }

    public function test_a_stored_profile_gets_every_area(): void
    {
        $profile = SkillProfile::fromArray(['security' => '80']);

        $this->assertSame([80, null], [$profile->valueOf(SkillArea::Security), $profile->valueOf(SkillArea::Ai)]);
    }

    /**
     * @param  array<string, int>  $values
     */
    private function profile(array $values): SkillProfile
    {
        return SkillProfile::fromArray($values);
    }

    public function test_an_overlaid_profile_keeps_its_own_values(): void
    {
        $profile = SkillProfile::fromArray(['ai' => 70])->overlaidOn(SkillProfile::fromArray(['ai' => 20, 'database' => 80]));

        $this->assertSame([70, 80], [$profile->valueOf(SkillArea::Ai), $profile->valueOf(SkillArea::Database)]);
    }

    public function test_overlaying_on_nothing_keeps_the_profile(): void
    {
        $this->assertNull(SkillProfile::fromArray(['ai' => 70])->overlaidOn(null)->valueOf(SkillArea::Database));
    }
}
