<?php

declare(strict_types=1);

namespace Tests\Feature\Levels;

use App\Enums\DemotionReason;
use App\Enums\Level;
use App\Enums\Track;
use App\Models\TrainingSettings;
use App\Repositories\TrainingSettingsRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class SwitchTrackTest extends TestCase
{
    use RefreshDatabase;

    private TrainingSettingsRepository $settings;

    protected function setUp(): void
    {
        parent::setUp();

        config(['training.defaults' => ['mode' => 'recommended', 'level' => 'dev_1', 'difficulty' => 1]]);
        $this->settings = new TrainingSettingsRepository;
        $mainTrack = $this->settings->current();
        $this->settings->changeLevel($mainTrack, Level::Dev2, 4);
        $this->settings->changeFocus($mainTrack, ['security']);
        $this->settings->startDemotionWatch($mainTrack, DemotionReason::LowAverage, 1);
    }

    public function test_switching_to_the_ai_track_starts_at_ai_fundamentals_with_the_default_difficulty(): void
    {
        $this->put(route('settings.track'), ['track' => 'ai'])->assertRedirect();

        $settings = $this->settings->current();
        $this->assertSame([Track::Ai, Level::AiFundamentals, 1], [$settings->track, $settings->currentLevel(), $settings->difficulty]);
    }

    public function test_the_ai_track_does_not_inherit_the_focus_or_the_demotion_watch_of_the_main_track(): void
    {
        $this->put(route('settings.track'), ['track' => 'ai']);

        $settings = $this->settings->current();
        $this->assertSame([[], null, null], [$settings->focus_domains, $settings->demotion_watch_reason, $settings->level_started_at]);
    }

    public function test_coming_back_to_the_main_track_restores_its_progress(): void
    {
        $this->put(route('settings.track'), ['track' => 'ai']);
        $this->settings->changeLevel($this->settings->current(), Level::AiApplied, 2);

        $this->put(route('settings.track'), ['track' => 'main']);

        $settings = $this->settings->current();
        $this->assertSame(
            [Level::Dev2, 1, ['security'], DemotionReason::LowAverage],
            [$settings->currentLevel(), $settings->difficulty, $settings->focus_domains, $settings->demotion_watch_reason],
        );
    }

    public function test_coming_back_to_the_ai_track_restores_its_progress(): void
    {
        $this->put(route('settings.track'), ['track' => 'ai']);
        $this->settings->changeLevel($this->settings->current(), Level::AiApplied, 2);
        $this->put(route('settings.track'), ['track' => 'main']);

        $this->put(route('settings.track'), ['track' => 'ai']);

        $settings = $this->settings->current();
        $this->assertSame([Level::AiApplied, 2], [$settings->currentLevel(), $settings->difficulty]);
    }

    public function test_switching_to_the_active_track_changes_nothing(): void
    {
        $this->put(route('settings.track'), ['track' => 'main']);

        $this->assertSame([Level::Dev2, ['security']], [$this->settings->current()->currentLevel(), $this->settings->current()->focus_domains]);
    }

    public function test_an_unknown_track_is_refused(): void
    {
        $this->put(route('settings.track'), ['track' => 'mobile'])->assertSessionHasErrors('track');
    }

    public function test_the_settings_page_offers_the_levels_and_domains_of_the_active_track(): void
    {
        $this->put(route('settings.track'), ['track' => 'ai']);

        $this->get(route('settings.edit'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('options.levels', fn (Collection $levels): bool => $levels->pluck('value')->all() === ['ai_fundamentals', 'ai_applied', 'ai_architecture'])
            ->where('options.domains', fn (Collection $domains): bool => $domains->contains('tool_calling'))
            ->etc());
    }

    public function test_saving_the_ai_track_settings_accepts_ai_levels_and_domains(): void
    {
        $this->put(route('settings.track'), ['track' => 'ai']);

        $this->put(route('settings.update'), ['mode' => 'manual', 'level' => 'ai_architecture', 'difficulty' => 3, 'focus_domains' => ['rag']])
            ->assertSessionHasNoErrors();

        $this->assertSame([Level::AiArchitecture, ['rag']], [$this->settings->current()->currentLevel(), $this->settings->current()->focus_domains]);
    }

    public function test_the_ai_track_settings_refuse_a_main_track_level(): void
    {
        $this->put(route('settings.track'), ['track' => 'ai']);

        $this->put(route('settings.update'), ['mode' => 'manual', 'level' => 'dev_2', 'difficulty' => 3])->assertSessionHasErrors('level');
    }

    public function test_switching_tracks_twice_right_after_the_first_settings_are_created_keeps_the_counters(): void
    {
        TrainingSettings::query()->delete();
        $repository = new TrainingSettingsRepository;
        $repository->switchTrack($repository->current(), Track::Ai);

        $repository->switchTrack($repository->current(), Track::Main);

        $this->assertSame([0, 0], [$repository->current()->difficulty_streak, $repository->current()->demotion_watch_reviews]);
    }
}
