<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Profile;

use App\Data\SkillResult;
use App\Enums\SkillArea;
use App\Enums\Track;
use App\Services\Profile\SkillProfileCalculator;
use Carbon\CarbonImmutable;
use Tests\TestCase;

class SkillProfileCalculatorTest extends TestCase
{
    private SkillProfileCalculator $calculator;

    private CarbonImmutable $now;

    protected function setUp(): void
    {
        parent::setUp();

        $this->calculator = new SkillProfileCalculator(halfLifeDays: 30, levelExamWeight: 2.0);
        $this->now = CarbonImmutable::parse('2026-12-08 12:00:00');
    }

    public function test_an_area_without_results_has_no_value(): void
    {
        $profile = $this->calculator->calculate([], $this->now);

        $this->assertNull($profile->valueOf(SkillArea::Security));
    }

    public function test_one_result_gives_its_score_to_the_area(): void
    {
        $profile = $this->calculator->calculate([$this->review('security', 80)], $this->now);

        $this->assertSame(80, $profile->valueOf(SkillArea::Security));
    }

    public function test_results_of_the_same_age_count_the_same(): void
    {
        $profile = $this->calculator->calculate([$this->review('database', 90), $this->review('database', 50)], $this->now);

        $this->assertSame(70, $profile->valueOf(SkillArea::Database));
    }

    public function test_a_recent_result_weighs_more_than_an_old_one(): void
    {
        // The old result is one half life old: weights 1 and 0.5, so (100 × 1 + 40 × 0.5) / 1.5 = 80.
        $profile = $this->calculator->calculate([$this->review('database', 100), $this->review('database', 40, daysAgo: 30)], $this->now);

        $this->assertSame(80, $profile->valueOf(SkillArea::Database));
    }

    public function test_a_level_exam_result_weighs_more(): void
    {
        // Weights 2 (exam) and 1: (90 × 2 + 60 × 1) / 3 = 80.
        $profile = $this->calculator->calculate([$this->review('security', 90, fromLevelExam: true), $this->review('security', 60)], $this->now);

        $this->assertSame(80, $profile->valueOf(SkillArea::Security));
    }

    public function test_results_after_the_moment_are_left_out(): void
    {
        $results = [$this->review('security', 40, daysAgo: 10), $this->review('security', 100)];

        $profile = $this->calculator->calculate($results, $this->now->subDays(5));

        $this->assertSame(40, $profile->valueOf(SkillArea::Security));
    }

    public function test_design_testing_and_api_go_into_code_design(): void
    {
        $results = [$this->review('design', 90), $this->review('testing', 60), $this->review('api_http', 30)];

        $this->assertSame(60, $this->calculator->calculate($results, $this->now)->valueOf(SkillArea::CodeDesign));
    }

    public function test_async_and_performance_go_into_concurrency(): void
    {
        $results = [$this->review('async_concurrency', 80), $this->review('performance', 40)];

        $this->assertSame(60, $this->calculator->calculate($results, $this->now)->valueOf(SkillArea::Concurrency));
    }

    public function test_infra_ci_and_observability_go_into_infra(): void
    {
        $results = [$this->review('infra_docker', 90), $this->review('ci_cd', 60), $this->review('observability', 30)];

        $this->assertSame(60, $this->calculator->calculate($results, $this->now)->valueOf(SkillArea::Infra));
    }

    public function test_architecture_has_its_own_area(): void
    {
        $this->assertSame(70, $this->calculator->calculate([$this->review('architecture', 70)], $this->now)->valueOf(SkillArea::Architecture));
    }

    public function test_reading_answers_go_into_fundamentals_with_the_fundamentals_domain(): void
    {
        $results = [$this->review('fundamentals', 80), SkillResult::reading(40, $this->now)];

        $this->assertSame(60, $this->calculator->calculate($results, $this->now)->valueOf(SkillArea::Fundamentals));
    }

    public function test_a_domain_of_one_area_does_not_change_another(): void
    {
        $profile = $this->calculator->calculate([$this->review('security', 80)], $this->now);

        $this->assertNull($profile->valueOf(SkillArea::Database));
    }

    public function test_any_domain_of_the_ai_track_goes_into_ai(): void
    {
        $result = new SkillResult(Track::Ai, 'prompting', 70, $this->now);

        $this->assertSame(70, $this->calculator->calculate([$result], $this->now)->valueOf(SkillArea::Ai));
    }

    public function test_a_domain_outside_every_area_is_ignored(): void
    {
        $this->assertFalse($this->calculator->calculate([$this->review('frontend', 70)], $this->now)->hasAnyValue());
    }

    public function test_the_value_is_rounded(): void
    {
        $results = [$this->review('security', 80), $this->review('security', 75)];

        $this->assertSame(78, $this->calculator->calculate($results, $this->now)->valueOf(SkillArea::Security));
    }

    private function review(string $domain, float $score, int $daysAgo = 0, bool $fromLevelExam = false): SkillResult
    {
        return new SkillResult(Track::Main, $domain, $score, $this->now->subDays($daysAgo), $fromLevelExam);
    }
}
