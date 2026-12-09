<?php

declare(strict_types=1);

namespace Tests\Feature\Frontend;

use App\Enums\Theme;
use App\Repositories\TrainingSettingsRepository;
use App\Repositories\UserProfileRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The screens still in Blade share the look of the React screens: the same theme, header and navigation.
 */
class BladeLayoutTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        (new TrainingSettingsRepository)->current();
    }

    public function test_a_blade_screen_uses_the_neutral_theme_by_default(): void
    {
        $this->get(route('level-exams.index'))->assertOk()->assertSee('data-theme="neutral"', escape: false);
    }

    public function test_a_blade_screen_follows_the_rpg_mode(): void
    {
        (new UserProfileRepository)->current()->update(['theme' => Theme::Rpg]);

        $this->get(route('level-exams.index'))->assertSee('data-theme="rpg"', escape: false);
    }

    public function test_the_header_shows_my_title_and_level(): void
    {
        $this->get(route('level-exams.index'))->assertSee('Estagiário · Dev 1');
    }

    public function test_the_header_keeps_the_less_used_screens_under_more(): void
    {
        $this->get(route('level-exams.index'))->assertSeeInOrder(['Mais', route('settings.edit')], escape: false);
    }
}
