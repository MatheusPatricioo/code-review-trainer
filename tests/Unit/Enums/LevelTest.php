<?php

declare(strict_types=1);

namespace Tests\Unit\Enums;

use App\Enums\Level;
use App\Enums\ReviewStatus;
use App\Enums\Track;
use LogicException;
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

    public function test_the_reading_level_comes_before_dev_1(): void
    {
        $this->assertSame([Level::Reading, Level::Dev1, Level::Dev2, Level::Dev3], Level::ofTrack(Track::Main));
    }

    public function test_the_ai_track_goes_from_fundamentals_to_architecture(): void
    {
        $this->assertSame([Level::AiFundamentals, Level::AiApplied, Level::AiArchitecture], Level::ofTrack(Track::Ai));
    }

    public function test_each_level_knows_its_track(): void
    {
        $this->assertSame([Track::Main, Track::Ai], [Level::Dev2->track(), Level::AiApplied->track()]);
    }

    public function test_the_next_ai_level_stays_in_the_ai_track(): void
    {
        $this->assertSame([Level::AiApplied, Level::AiArchitecture, null], [
            Level::AiFundamentals->next(), Level::AiApplied->next(), Level::AiArchitecture->next(),
        ]);
    }

    public function test_an_ai_demotion_stops_at_ai_fundamentals(): void
    {
        $this->assertSame([null, Level::AiFundamentals, Level::AiApplied], [
            Level::AiFundamentals->previousWithPullRequests(), Level::AiApplied->previousWithPullRequests(), Level::AiArchitecture->previousWithPullRequests(),
        ]);
    }

    public function test_every_ai_level_has_pull_requests(): void
    {
        $this->assertSame([true, true, true], [
            Level::AiFundamentals->hasPullRequests(), Level::AiApplied->hasPullRequests(), Level::AiArchitecture->hasPullRequests(),
        ]);
    }

    public function test_ai_architecture_expects_a_deep_dive_like_dev_3(): void
    {
        $this->assertSame([true, false], [Level::AiArchitecture->expectsDeepDive(), Level::AiApplied->expectsDeepDive()]);
    }

    public function test_ai_pull_requests_integrate_ai_into_a_system(): void
    {
        $this->assertStringContainsString('integrates an LLM', Level::AiApplied->generationGuidelines());
    }

    public function test_each_ai_level_has_its_own_explanation_depth(): void
    {
        $depths = [Level::AiFundamentals->explanationDepth(), Level::AiApplied->explanationDepth(), Level::AiArchitecture->explanationDepth()];

        $this->assertCount(3, array_unique($depths));
    }

    public function test_the_reading_level_has_no_pull_requests(): void
    {
        $this->assertFalse(Level::Reading->hasPullRequests());
    }

    public function test_the_dev_levels_have_pull_requests(): void
    {
        $this->assertTrue(Level::Dev1->hasPullRequests());
        $this->assertTrue(Level::Dev2->hasPullRequests());
        $this->assertTrue(Level::Dev3->hasPullRequests());
    }

    public function test_the_reading_level_refuses_pull_request_guidelines(): void
    {
        $this->expectException(LogicException::class);

        Level::Reading->generationGuidelines();
    }

    public function test_each_pull_request_level_has_its_own_explanation_depth(): void
    {
        $depths = [Level::Dev1->explanationDepth(), Level::Dev2->explanationDepth(), Level::Dev3->explanationDepth()];

        $this->assertCount(3, array_unique($depths));
    }

    public function test_the_reading_level_has_no_lesson_explanation(): void
    {
        $this->expectException(LogicException::class);

        Level::Reading->explanationDepth();
    }

    public function test_dev_1_and_ai_fundamentals_are_the_entry_levels(): void
    {
        $this->assertSame([true, true, false, false], [
            Level::Dev1->isEntryLevel(), Level::AiFundamentals->isEntryLevel(), Level::Dev2->isEntryLevel(), Level::AiApplied->isEntryLevel(),
        ]);
    }

    public function test_an_ai_architecture_review_asks_for_the_deep_dive_after_the_why_question(): void
    {
        $this->assertSame(ReviewStatus::AwaitingDeepDive, ReviewStatus::afterConceptQuestion(Level::AiArchitecture));
    }

    public function test_a_main_track_level_is_labeled_by_its_short_name(): void
    {
        $this->assertSame('Dev 2', Level::Dev2->label());
    }

    public function test_the_reading_level_is_labeled_in_portuguese(): void
    {
        $this->assertSame('Leitura', Level::Reading->label());
    }

    public function test_an_ai_track_level_is_labeled_with_the_track(): void
    {
        $this->assertSame('IA Aplicada', Level::AiApplied->label());
    }
}
