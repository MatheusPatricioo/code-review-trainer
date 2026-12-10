<?php

declare(strict_types=1);

namespace Tests\Feature\Git;

use App\Contracts\GitHostingClient;
use App\Infrastructure\Git\GitLabClient;
use App\Repositories\TrainingSettingsRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class GitSettingsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['git.provider' => 'github', 'git.repository' => 'me/training', 'git.token' => 'secret-token']);
    }

    public function test_the_git_mode_starts_off_with_the_repository_of_the_env(): void
    {
        $this->get('/settings')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('git.enabled', false)
            ->where('git.provider', 'github')
            ->where('git.repository', 'me/training')
            ->where('git.hasToken', true));
    }

    public function test_turning_the_git_mode_on_saves_the_provider_and_the_repository(): void
    {
        $this->put('/settings/git', ['enabled' => true, 'provider' => 'gitlab', 'repository' => 'team/training'])
            ->assertRedirect('/settings');

        $settings = (new TrainingSettingsRepository)->current();
        $this->assertSame([true, 'gitlab', 'team/training'], [$settings->git_enabled, $settings->git_provider, $settings->git_repository]);
    }

    public function test_the_saved_provider_and_repository_are_the_ones_used(): void
    {
        $this->put('/settings/git', ['enabled' => true, 'provider' => 'gitlab', 'repository' => 'team/training']);

        $this->assertInstanceOf(GitLabClient::class, $this->app->make(GitHostingClient::class));
    }

    public function test_the_git_mode_does_not_turn_on_without_a_token_in_the_env(): void
    {
        config(['git.token' => null]);

        $this->put('/settings/git', ['enabled' => true, 'provider' => 'github', 'repository' => 'me/training'])
            ->assertSessionHasErrors('enabled');

        $this->assertFalse((new TrainingSettingsRepository)->current()->git_enabled);
    }

    public function test_the_repository_must_look_like_owner_and_name(): void
    {
        $this->put('/settings/git', ['enabled' => true, 'provider' => 'github', 'repository' => 'https://github.com/me/training'])
            ->assertSessionHasErrors('repository');
    }

    public function test_turning_it_off_keeps_the_repository(): void
    {
        $this->put('/settings/git', ['enabled' => true, 'provider' => 'github', 'repository' => 'me/training']);

        $this->put('/settings/git', ['enabled' => false, 'provider' => 'github', 'repository' => 'me/training']);

        $settings = (new TrainingSettingsRepository)->current();
        $this->assertSame([false, 'me/training'], [$settings->git_enabled, $settings->git_repository]);
    }
}
