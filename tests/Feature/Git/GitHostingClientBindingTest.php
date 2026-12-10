<?php

declare(strict_types=1);

namespace Tests\Feature\Git;

use App\Contracts\GitHostingClient;
use App\Exceptions\GitHostingException;
use App\Infrastructure\Git\GitHubClient;
use App\Infrastructure\Git\GitLabClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GitHostingClientBindingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['git.repository' => 'me/training']);
    }

    public function test_github_is_used_when_configured(): void
    {
        config(['git.provider' => 'github']);

        $this->assertInstanceOf(GitHubClient::class, $this->app->make(GitHostingClient::class));
    }

    public function test_gitlab_is_used_when_configured(): void
    {
        config(['git.provider' => 'gitlab']);

        $this->assertInstanceOf(GitLabClient::class, $this->app->make(GitHostingClient::class));
    }

    public function test_without_a_repository_the_git_mode_explains_what_is_missing(): void
    {
        config(['git.repository' => null]);

        $this->expectException(GitHostingException::class);
        $this->expectExceptionMessage('GIT_REPOSITORY');

        $this->app->make(GitHostingClient::class);
    }
}
