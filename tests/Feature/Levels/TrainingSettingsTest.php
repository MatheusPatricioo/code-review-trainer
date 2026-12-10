<?php

declare(strict_types=1);

namespace Tests\Feature\Levels;

use App\Data\PullRequestTopic;
use App\Enums\Level;
use App\Enums\LevelChangeReason;
use App\Enums\Track;
use App\Enums\TrainingMode;
use App\Models\LevelChange;
use App\Models\PullRequest;
use App\Models\TrainingSettings;
use App\Repositories\PullRequestRepository;
use App\Repositories\TrainingSettingsRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia;
use Tests\Support\PullRequestExamples;
use Tests\TestCase;

class TrainingSettingsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
        config(['training.defaults' => ['mode' => 'recommended', 'level' => 'dev_1', 'difficulty' => 1]]);
    }

    public function test_choosing_another_level_goes_into_the_level_history(): void
    {
        $this->put(route('settings.update'), $this->form(['level' => 'dev_2']));

        $change = LevelChange::query()->sole();
        $this->assertSame([Level::Dev1, Level::Dev2, LevelChangeReason::Manual], [$change->from_level, $change->to_level, $change->reason]);
    }

    public function test_saving_the_same_level_adds_nothing_to_the_level_history(): void
    {
        $this->put(route('settings.update'), $this->form(['difficulty' => 3]));

        $this->assertDatabaseCount('level_changes', 0);
    }

    public function test_the_first_settings_come_from_the_config(): void
    {
        $settings = (new TrainingSettingsRepository)->current();

        $this->assertSame(
            [Track::Main, TrainingMode::Recommended, Level::Dev1, 1, []],
            [$settings->track, $settings->mode, $settings->currentLevel(), $settings->difficulty, $settings->focus_domains],
        );
    }

    public function test_there_is_only_one_settings_record(): void
    {
        (new TrainingSettingsRepository)->current();
        (new TrainingSettingsRepository)->current();

        $this->assertSame(1, TrainingSettings::query()->count());
    }

    public function test_the_settings_page_shows_the_current_settings(): void
    {
        $this->get(route('settings.edit'))->assertInertia(fn (AssertableInertia $page) => $page
            ->component('Levels/Settings')
            ->where('settings.mode', 'recommended')
            ->where('settings.level', 'dev_1')
            ->where('settings.track', 'main')
            ->where('options.difficulty', ['min' => 1, 'max' => 5])
            ->etc());
    }

    public function test_saving_the_settings_keeps_mode_level_difficulty_and_focus(): void
    {
        $this->put(route('settings.update'), $this->form(['mode' => 'manual', 'level' => 'dev_3', 'difficulty' => 4, 'focus_domains' => ['security', 'ci_cd']]))
            ->assertRedirect(route('settings.edit'));

        $settings = (new TrainingSettingsRepository)->current();
        $this->assertSame(
            [TrainingMode::Manual, Level::Dev3, 4, ['security', 'ci_cd']],
            [$settings->mode, $settings->currentLevel(), $settings->difficulty, $settings->focus_domains],
        );
    }

    public function test_saving_without_focus_domains_trains_every_domain(): void
    {
        $this->put(route('settings.update'), $this->form(['focus_domains' => ['security']]));
        $this->put(route('settings.update'), $this->form());

        $this->assertSame([], (new TrainingSettingsRepository)->current()->focus_domains);
    }

    public function test_a_level_without_pull_requests_is_refused(): void
    {
        $this->put(route('settings.update'), $this->form(['level' => 'reading']))->assertSessionHasErrors('level');
    }

    public function test_a_difficulty_outside_one_to_five_is_refused(): void
    {
        $this->put(route('settings.update'), $this->form(['difficulty' => 6]))->assertSessionHasErrors('difficulty');
    }

    public function test_an_unknown_focus_domain_is_refused(): void
    {
        $this->put(route('settings.update'), $this->form(['focus_domains' => ['cooking']]))->assertSessionHasErrors('focus_domains.0');
    }

    public function test_the_training_uses_the_level_of_the_settings(): void
    {
        $this->put(route('settings.update'), $this->form(['level' => 'dev_2', 'difficulty' => 2]));
        $this->readyPullRequest(Level::Dev1);
        $dev2 = $this->readyPullRequest(Level::Dev2);

        $this->post(route('pull-requests.store'))->assertRedirect(route('pull-requests.show', $dev2));
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function form(array $overrides = []): array
    {
        return ['mode' => 'recommended', 'level' => 'dev_1', 'difficulty' => 1, ...$overrides];
    }

    private function readyPullRequest(Level $level): PullRequest
    {
        $repository = new PullRequestRepository;
        $pullRequest = $repository->create(PullRequestExamples::generated(topic: new PullRequestTopic('database', 'indexes'), level: $level), diff: '');
        $repository->markReady($pullRequest, 'groq/groq-model');

        return $pullRequest;
    }
}
