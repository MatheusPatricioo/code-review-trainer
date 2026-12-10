<?php

declare(strict_types=1);

namespace Tests\Feature\AiTrack;

use App\Enums\Track;
use App\Repositories\TrainingSettingsRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia;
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
        $this->get(route('dashboard'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('filter.track', 'ai')
            ->where('filterOptions.levels', fn (Collection $levels): bool => $levels->pluck('value')->all() === ['ai_fundamentals', 'ai_applied', 'ai_architecture'])
            ->etc());
    }

    public function test_the_profile_counts_the_levels_of_the_active_track(): void
    {
        $this->get(route('profile.show'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('activities', fn (Collection $activities): bool => $activities->pluck('level')->all() === ['IA Fundamentos', 'IA Aplicada', 'IA Arquitetura'])
            ->etc());
    }

    public function test_the_level_exam_page_opens_in_the_ai_track(): void
    {
        $this->get(route('level-exams.index'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('level', 'IA Fundamentos')
            ->etc());
    }

    public function test_the_placement_page_offers_the_ai_levels_to_skip(): void
    {
        $this->get(route('placement.index'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('levels', fn (Collection $levels): bool => $levels->pluck('value')->all() === ['ai_fundamentals', 'ai_applied', 'ai_architecture'])
            ->where('defaultLevel', 'ai_fundamentals')
            ->etc());
    }

    public function test_the_home_page_opens_in_the_ai_track(): void
    {
        $this->get(route('home'))->assertOk();
    }

    public function test_the_home_page_offers_the_next_item_of_the_track(): void
    {
        $this->get(route('home'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('nextUrl', route('training.next'))
            ->etc());
    }

    public function test_every_page_knows_the_active_track(): void
    {
        $this->get(route('home'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('player.track', 'ai')
            ->etc());
    }

    public function test_the_settings_page_offers_both_tracks_with_the_active_one_chosen(): void
    {
        $this->get(route('settings.edit'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('settings.track', 'ai')
            ->where('options.tracks', fn (Collection $tracks): bool => $tracks->pluck('value')->all() === ['main', 'ai'])
            ->where('urls.switchTrack', route('settings.track'))
            ->etc());
    }

    public function test_the_dashboard_can_switch_the_active_track_and_ask_for_the_next_item(): void
    {
        $this->get(route('dashboard', ['track' => 'main']))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('activeTrack', 'ai')
            ->where('urls.switchTrack', route('settings.track'))
            ->where('urls.next', route('training.next'))
            ->etc());
    }
}
