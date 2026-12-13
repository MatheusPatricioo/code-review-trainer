<?php

declare(strict_types=1);

namespace Tests\Feature\Profile;

use App\Enums\Level;
use App\Enums\LevelChangeReason;
use App\Enums\Theme;
use App\Enums\Track;
use App\Models\ReadingLevelPassage;
use App\Models\TrainingSettings;
use App\Repositories\LevelChangeRepository;
use App\Repositories\TrainingSettingsRepository;
use App\Repositories\UserProfileRepository;
use App\UseCases\Profile\FindTrackPosition;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class TitleAndThemeTest extends TestCase
{
    use RefreshDatabase;

    private TrainingSettings $settings;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
        config(['themes.late_from_difficulty' => 4]);
        $this->settings = (new TrainingSettingsRepository)->current();
        $this->settings->update(['levels' => ['main' => 'dev_2'], 'difficulty' => 2]);
    }

    public function test_the_profile_shows_the_title_of_my_level_and_difficulty(): void
    {
        $this->get(route('profile.show'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('player.title', ['name' => 'Pleno', 'position' => 'dev_2_early'])
            ->etc());
    }

    public function test_the_title_follows_the_difficulty(): void
    {
        $this->settings->update(['difficulty' => 5]);

        $this->get(route('profile.show'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('player.title.name', 'Sênior')
            ->etc());
    }

    public function test_choosing_the_matrix_theme_saves_it(): void
    {
        $this->put(route('profile.theme'), ['theme' => 'matrix'])->assertSessionHas('status', 'Tema Matrix ligado.');

        $this->assertSame(Theme::Matrix, (new UserProfileRepository)->current()->theme);
    }

    public function test_the_matrix_theme_shows_the_matrix_title(): void
    {
        (new UserProfileRepository)->current()->update(['theme' => Theme::Matrix]);

        $this->get(route('profile.show'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('player.title.name', 'Intruso')
            ->etc());
    }

    public function test_every_page_gets_the_theme_picker(): void
    {
        $this->get(route('profile.show'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('player.themes', [
                ['value' => 'neutral', 'label' => 'Padrão'],
                ['value' => 'rpg', 'label' => 'RPG'],
                ['value' => 'matrix', 'label' => 'Matrix'],
            ])
            ->where('player.themeUrl', route('profile.theme'))
            ->etc());
    }

    public function test_turning_on_the_rpg_mode_saves_the_theme(): void
    {
        $this->from(route('profile.show'))->put(route('profile.theme'), ['theme' => 'rpg'])->assertRedirect(route('profile.show'));

        $this->assertSame(Theme::Rpg, (new UserProfileRepository)->current()->theme);
    }

    public function test_turning_off_the_rpg_mode_goes_back_to_neutral(): void
    {
        (new UserProfileRepository)->current()->update(['theme' => Theme::Rpg]);

        $this->put(route('profile.theme'), ['theme' => 'neutral']);

        $this->assertSame(Theme::Neutral, (new UserProfileRepository)->current()->theme);
    }

    public function test_an_unknown_theme_is_refused(): void
    {
        $this->put(route('profile.theme'), ['theme' => 'anime'])->assertSessionHasErrors('theme');
    }

    public function test_the_rpg_mode_shows_the_rpg_title(): void
    {
        (new UserProfileRepository)->current()->update(['theme' => Theme::Rpg]);

        $this->get(route('profile.show'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('player.title.name', 'Guerreiro')
            ->etc());
    }

    public function test_moving_up_a_title_shows_the_animation(): void
    {
        $this->get(route('profile.show'));
        $this->settings->update(['difficulty' => 4]);

        $this->get(route('profile.show'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('player.justMovedUp', true)
            ->etc());
    }

    public function test_the_animation_shows_only_once(): void
    {
        $this->get(route('profile.show'));
        $this->settings->update(['difficulty' => 4]);
        $this->get(route('profile.show'));

        $this->get(route('profile.show'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('player.justMovedUp', false)
            ->etc());
    }

    public function test_the_first_visit_has_no_animation(): void
    {
        $this->get(route('profile.show'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('player.justMovedUp', false)
            ->etc());
    }

    public function test_placed_in_reading_my_position_is_reading(): void
    {
        $this->placeIn(Level::Reading);

        $this->assertSame(Level::Reading, app(FindTrackPosition::class)->execute()->level);
    }

    public function test_after_passing_the_reading_exam_my_position_is_the_settings_level(): void
    {
        $this->placeIn(Level::Reading);
        $this->travel(1)->minutes();
        ReadingLevelPassage::query()->create(['attempts_count' => 30, 'recent_accuracy' => 0.9, 'construct_accuracies' => [], 'explanation_average' => 8.0]);

        $this->assertSame(Level::Dev1, app(FindTrackPosition::class)->execute()->level);
    }

    public function test_choosing_a_level_after_the_placement_leaves_the_reading_level(): void
    {
        $this->placeIn(Level::Reading);
        $this->travel(1)->minutes();
        (new TrainingSettingsRepository)->changeLevel($this->settings->fresh(), Level::Dev2, 1);

        $this->assertSame(Level::Dev2, app(FindTrackPosition::class)->execute()->level);
    }

    public function test_placed_in_a_pull_request_level_my_position_is_that_level(): void
    {
        $this->placeIn(Level::Dev3);

        $this->assertSame(Level::Dev3, app(FindTrackPosition::class)->execute()->level);
    }

    public function test_in_the_ai_track_a_main_track_placement_in_reading_does_not_apply(): void
    {
        $this->placeIn(Level::Reading);
        $repository = new TrainingSettingsRepository;

        $repository->switchTrack($repository->current(), Track::Ai);

        $this->assertSame(Level::AiFundamentals, app(FindTrackPosition::class)->execute()->level);
    }

    public function test_switching_to_a_track_with_a_lower_title_shows_no_animation_when_coming_back(): void
    {
        $repository = new TrainingSettingsRepository;
        $this->get(route('profile.show'));
        $repository->switchTrack($repository->current(), Track::Ai);
        $this->get(route('profile.show'));

        $repository->switchTrack($repository->current(), Track::Main);

        $this->get(route('profile.show'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('player.justMovedUp', false)
            ->etc());
    }

    public function test_the_ai_track_shows_its_own_title(): void
    {
        $repository = new TrainingSettingsRepository;
        $repository->switchTrack($repository->current(), Track::Ai);

        $this->get(route('profile.show'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('player.title.name', 'Dev IA Iniciante')
            ->etc());
    }

    private function placeIn(Level $level): void
    {
        $repository = new TrainingSettingsRepository;
        $repository->changeLevel($this->settings->fresh(), $level === Level::Reading ? Level::Dev1 : $level, 1);
        (new LevelChangeRepository)->create(Track::Main, Level::Dev2, $level, LevelChangeReason::Placement, []);
    }
}
