<?php

declare(strict_types=1);

namespace Tests\Feature\Frontend;

use App\Data\XpAward;
use App\Enums\Level;
use App\Enums\Theme;
use App\Enums\Track;
use App\Enums\XpReason;
use App\Enums\XpSource;
use App\Models\TrainingSettings;
use App\Models\UserProfile;
use App\Repositories\TrainingSettingsRepository;
use App\Repositories\UserProfileRepository;
use App\Repositories\XpTransactionRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

/**
 * The "player" every React page gets: my name, title, theme and XP bar, for the header and the RPG mode (spec, sections 8.7 and 8.8).
 */
class SharedPlayerTest extends TestCase
{
    use RefreshDatabase;

    private TrainingSettings $settings;

    private UserProfile $profile;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
        config(['themes.late_from_difficulty' => 4, 'xp.bar_size.dev_2' => 800]);
        $this->settings = (new TrainingSettingsRepository)->current();
        $this->settings->update(['levels' => ['main' => 'dev_2'], 'difficulty' => 2]);
        $this->profile = (new UserProfileRepository)->current();
        $this->profile->update(['display_name' => 'Ana']);
    }

    public function test_every_page_gets_my_name_and_level(): void
    {
        $this->get(route('pull-requests.index'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('player.name', 'Ana')
            ->where('player.level', 'Dev 2')
            ->where('player.difficulty', 2)
            ->etc());
    }

    public function test_every_page_gets_my_title_in_the_neutral_theme(): void
    {
        $this->get(route('pull-requests.index'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('player.theme', 'neutral')
            ->where('player.title', ['name' => 'Pleno', 'position' => 'dev_2_early'])
            ->etc());
    }

    public function test_the_rpg_mode_shares_the_rpg_title(): void
    {
        $this->profile->update(['theme' => Theme::Rpg]);

        $this->get(route('pull-requests.index'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('player.theme', 'rpg')
            ->where('player.title.name', 'Guerreiro')
            ->etc());
    }

    public function test_the_theme_colors_come_from_the_config(): void
    {
        config(['themes.themes.neutral.colors' => ['primary' => '#111111', 'accent' => '#222222', 'border' => '#333333', 'bar' => '#444444']]);

        $this->get(route('pull-requests.index'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('player.colors', ['primary' => '#111111', 'accent' => '#222222', 'border' => '#333333', 'bar' => '#444444'])
            ->etc());
    }

    public function test_the_next_title_is_shared(): void
    {
        $this->get(route('pull-requests.index'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('player.nextTitle', ['name' => 'Sênior', 'position' => 'dev_2_late'])
            ->etc());
    }

    public function test_the_last_title_has_no_next_one(): void
    {
        $this->settings->update(['levels' => ['main' => 'dev_3']]);

        $this->get(route('pull-requests.index'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('player.nextTitle', null)
            ->etc());
    }

    public function test_the_xp_bar_of_my_level_is_shared(): void
    {
        (new XpTransactionRepository)->create(Track::Main, Level::Dev2, XpSource::Review, 1, new XpAward(320, XpReason::ReviewPassed), 320);

        $this->get(route('pull-requests.index'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('player.xp', ['balance' => 320, 'size' => 800, 'percent' => 40, 'full' => false])
            ->etc());
    }

    public function test_the_first_visit_does_not_show_a_new_title(): void
    {
        $this->get(route('pull-requests.index'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('player.justMovedUp', false)
            ->etc());
    }

    public function test_moving_up_a_title_is_shared(): void
    {
        $this->get(route('pull-requests.index'));
        $this->settings->update(['difficulty' => 4]);

        $this->get(route('pull-requests.index'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('player.justMovedUp', true)
            ->etc());
    }

    public function test_a_new_title_is_shared_only_once(): void
    {
        $this->get(route('pull-requests.index'));
        $this->settings->update(['difficulty' => 4]);
        $this->get(route('pull-requests.index'));

        $this->get(route('pull-requests.index'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('player.justMovedUp', false)
            ->etc());
    }

    public function test_without_an_avatar_no_avatar_url_is_shared(): void
    {
        $this->get(route('pull-requests.index'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('player.avatarUrl', null)
            ->etc());
    }

    public function test_with_an_avatar_its_url_is_shared(): void
    {
        $this->profile->update(['avatar_path' => 'avatars/ana.png']);

        $this->get(route('pull-requests.index'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('player.avatarUrl', route('profile.avatar'))
            ->etc());
    }

    public function test_the_profile_url_is_shared(): void
    {
        $this->get(route('pull-requests.index'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('player.profileUrl', route('profile.show'))
            ->etc());
    }
}
