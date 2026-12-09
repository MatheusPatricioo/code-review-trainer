<?php

declare(strict_types=1);

namespace Tests\Feature\AiTrack;

use App\Enums\Track;
use App\Repositories\TrainingSettingsRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class AiTrackPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
        $settings = new TrainingSettingsRepository;
        $settings->switchTrack($settings->current(), Track::Ai);
    }

    public function test_the_dashboard_opens_on_the_active_track_with_its_levels(): void
    {
        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('value="ai_applied"', escape: false)
            ->assertDontSee('value="dev_2"', escape: false);
    }

    public function test_the_profile_counts_the_levels_of_the_active_track(): void
    {
        $this->get(route('profile.show'))->assertOk()->assertSee('ai_architecture')->assertDontSee('dev_3');
    }

    public function test_the_level_exam_page_opens_in_the_ai_track(): void
    {
        $this->get(route('level-exams.index'))->assertOk()->assertSee('ai_fundamentals');
    }

    public function test_the_placement_page_offers_the_ai_levels_to_skip(): void
    {
        $this->get(route('placement.index'))->assertOk()->assertSee('<option value="ai_fundamentals"', escape: false)->assertDontSee('<option value="reading"', escape: false);
    }

    public function test_the_home_page_opens_in_the_ai_track(): void
    {
        $this->get(route('home'))->assertOk();
    }
}
