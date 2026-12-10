<?php

declare(strict_types=1);

namespace Tests\Feature\PullRequests;

use App\Data\PullRequestCriteria;
use App\Data\PullRequestTopic;
use App\Enums\Level;
use App\Enums\Track;
use App\Models\PullRequest;
use App\Repositories\PullRequestRepository;
use App\Services\PullRequests\PullRequestPicker;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\PullRequestExamples;
use Tests\TestCase;

class PullRequestPickerTest extends TestCase
{
    use RefreshDatabase;

    private PullRequestRepository $repository;

    private PullRequestPicker $picker;

    private PullRequestCriteria $dev1;

    protected function setUp(): void
    {
        parent::setUp();

        $this->repository = new PullRequestRepository;
        $this->picker = new PullRequestPicker($this->repository);
        $this->dev1 = new PullRequestCriteria(Track::Main, Level::Dev1);
    }

    public function test_it_reuses_a_ready_pull_request(): void
    {
        $ready = $this->readyPullRequest('database', 'indexes');

        $this->assertTrue($ready->is($this->picker->pick($this->dev1, reviewedPullRequestIds: [], recentTopics: [])));
    }

    public function test_it_ignores_pull_requests_that_are_not_ready(): void
    {
        $this->repository->create(PullRequestExamples::generated(), diff: '');

        $this->assertNull($this->picker->pick($this->dev1, reviewedPullRequestIds: [], recentTopics: []));
    }

    public function test_it_ignores_pull_requests_already_reviewed(): void
    {
        $reviewed = $this->readyPullRequest('database', 'indexes');

        $this->assertNull($this->picker->pick($this->dev1, reviewedPullRequestIds: [$reviewed->id], recentTopics: []));
    }

    public function test_it_ignores_pull_requests_of_another_level(): void
    {
        $this->readyPullRequest('database', 'indexes', Level::Dev2);

        $this->assertNull($this->picker->pick($this->dev1, reviewedPullRequestIds: [], recentTopics: []));
    }

    public function test_it_only_picks_the_requested_domain(): void
    {
        $this->readyPullRequest('database', 'indexes');
        $security = $this->readyPullRequest('security', 'XSS');

        $picked = $this->picker->pick(new PullRequestCriteria(Track::Main, Level::Dev1, domain: 'security'), [], []);

        $this->assertTrue($security->is($picked));
    }

    public function test_it_only_picks_the_requested_topic(): void
    {
        $this->readyPullRequest('database', 'indexes');
        $transactions = $this->readyPullRequest('database', 'transactions');

        $picked = $this->picker->pick(new PullRequestCriteria(Track::Main, Level::Dev1, domain: 'database', topic: 'transactions'), [], []);

        $this->assertTrue($transactions->is($picked));
    }

    public function test_it_avoids_a_recent_topic(): void
    {
        $this->readyPullRequest('database', 'indexes');
        $other = $this->readyPullRequest('security', 'XSS');

        $picked = $this->picker->pick($this->dev1, [], recentTopics: [new PullRequestTopic('database', 'indexes')]);

        $this->assertTrue($other->is($picked));
    }

    public function test_it_still_reuses_a_recent_topic_when_it_is_the_only_one(): void
    {
        $only = $this->readyPullRequest('database', 'indexes');

        $picked = $this->picker->pick($this->dev1, [], recentTopics: [new PullRequestTopic('database', 'indexes')]);

        $this->assertTrue($only->is($picked));
    }

    public function test_it_prefers_a_pull_request_of_a_preferred_topic(): void
    {
        $this->readyPullRequest('database', 'indexes');
        $preferred = $this->readyPullRequest('security', 'XSS');

        $picked = $this->picker->pick($this->dev1, [], recentTopics: [], preferredTopics: [new PullRequestTopic('security', 'XSS')]);

        $this->assertTrue($preferred->is($picked));
    }

    public function test_it_reuses_another_topic_when_no_pull_request_of_a_preferred_topic_is_ready(): void
    {
        $other = $this->readyPullRequest('database', 'indexes');

        $picked = $this->picker->pick($this->dev1, [], recentTopics: [], preferredTopics: [new PullRequestTopic('security', 'XSS')]);

        $this->assertTrue($other->is($picked));
    }

    public function test_a_recent_preferred_topic_is_not_preferred(): void
    {
        $this->readyPullRequest('security', 'XSS');
        $other = $this->readyPullRequest('database', 'indexes');

        $picked = $this->picker->pick(
            $this->dev1,
            [],
            recentTopics: [new PullRequestTopic('security', 'XSS')],
            preferredTopics: [new PullRequestTopic('security', 'XSS')],
        );

        $this->assertTrue($other->is($picked));
    }

    public function test_it_prefers_a_pull_request_of_the_weak_area(): void
    {
        $this->readyPullRequest('database', 'indexes');
        $weakArea = $this->readyPullRequest('security', 'XSS');

        $picked = $this->picker->pick($this->dev1, [], recentTopics: [], weakAreaDomains: ['security']);

        $this->assertTrue($weakArea->is($picked));
    }

    public function test_it_reuses_another_area_when_no_pull_request_of_the_weak_area_is_ready(): void
    {
        $other = $this->readyPullRequest('database', 'indexes');

        $picked = $this->picker->pick($this->dev1, [], recentTopics: [], weakAreaDomains: ['security']);

        $this->assertTrue($other->is($picked));
    }

    public function test_a_preferred_topic_comes_before_the_weak_area(): void
    {
        $this->readyPullRequest('security', 'XSS');
        $due = $this->readyPullRequest('database', 'indexes');

        $picked = $this->picker->pick($this->dev1, [], recentTopics: [], preferredTopics: [new PullRequestTopic('database', 'indexes')], weakAreaDomains: ['security']);

        $this->assertTrue($due->is($picked));
    }

    public function test_a_recent_topic_of_the_weak_area_is_not_preferred(): void
    {
        $this->readyPullRequest('security', 'XSS');
        $other = $this->readyPullRequest('database', 'indexes');

        $picked = $this->picker->pick($this->dev1, [], recentTopics: [new PullRequestTopic('security', 'XSS')], weakAreaDomains: ['security']);

        $this->assertTrue($other->is($picked));
    }

    private function readyPullRequest(string $domain, string $topic, Level $level = Level::Dev1): PullRequest
    {
        $pullRequest = $this->repository->create(
            PullRequestExamples::generated(topic: new PullRequestTopic($domain, $topic), level: $level),
            diff: '',
        );
        $this->repository->markReady($pullRequest, 'groq/groq-model');

        return $pullRequest;
    }
}
