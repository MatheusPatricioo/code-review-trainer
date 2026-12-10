<?php

declare(strict_types=1);

namespace Tests\Feature\AiTrack;

use App\Enums\ChallengeType;
use App\Enums\PullRequestStatus;
use App\Enums\Track;
use App\Enums\TrainingFormat;
use App\Jobs\GenerateConceptChallengeJob;
use App\Repositories\TrainingSettingsRepository;
use App\Services\Challenges\TrainingFormatDraw;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\Support\ConceptChallengeExamples;
use Tests\TestCase;

class NextTrainingItemPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
        $settings = new TrainingSettingsRepository;
        $settings->switchTrack($settings->current(), Track::Ai);
    }

    public function test_next_opens_a_ready_concept_challenge(): void
    {
        $this->drawAlways(TrainingFormat::Concept);
        $challenge = ConceptChallengeExamples::readyChallenge();

        $this->post(route('training.next'))->assertRedirect(route('challenges.show', $challenge));
    }

    public function test_next_without_a_ready_challenge_generates_one_and_waits(): void
    {
        $this->drawAlways(TrainingFormat::Scenario);

        $this->post(route('training.next'))->assertRedirect(route('challenges.waiting'));

        Queue::assertPushed(GenerateConceptChallengeJob::class, fn (GenerateConceptChallengeJob $job): bool => $job->type === ChallengeType::Scenario);
    }

    public function test_next_drawing_a_pull_request_waits_on_the_pull_request_page(): void
    {
        $this->drawAlways(TrainingFormat::PullRequest);

        $this->post(route('training.next'))->assertRedirect(route('pull-requests.waiting'));
    }

    public function test_the_waiting_page_opens_the_challenge_once_it_is_ready(): void
    {
        $this->drawAlways(TrainingFormat::Concept);
        $this->post(route('training.next'));
        $challenge = ConceptChallengeExamples::readyChallenge();

        $this->get(route('challenges.waiting'))->assertRedirect(route('challenges.show', $challenge));
    }

    public function test_the_waiting_page_keeps_the_format_already_drawn(): void
    {
        $this->drawAlways(TrainingFormat::Scenario);
        $this->post(route('training.next'));
        ConceptChallengeExamples::readyChallenge(['type' => ChallengeType::Concept]);

        $this->get(route('challenges.waiting'))->assertInertia(fn ($page) => $page->component('Challenges/Waiting'));
    }

    public function test_the_waiting_page_does_not_ask_for_another_generation(): void
    {
        $this->drawAlways(TrainingFormat::Concept);
        $this->post(route('training.next'));
        ConceptChallengeExamples::readyChallenge(['status' => PullRequestStatus::Rejected]);

        $this->get(route('challenges.waiting'));

        Queue::assertPushed(GenerateConceptChallengeJob::class, 1);
    }

    public function test_the_waiting_page_gives_up_after_the_waiting_limit(): void
    {
        config(['review.on_demand_wait_minutes' => 10]);
        $this->drawAlways(TrainingFormat::Concept);
        $this->post(route('training.next'));
        $this->travel(11)->minutes();

        $this->get(route('challenges.waiting'))->assertRedirect(route('home'))->assertSessionHas('error');
    }

    public function test_the_main_track_next_is_always_a_pull_request(): void
    {
        $settings = new TrainingSettingsRepository;
        $settings->switchTrack($settings->current(), Track::Main);

        $this->post(route('training.next'))->assertRedirect(route('pull-requests.waiting'));
    }

    private function drawAlways(TrainingFormat $format): void
    {
        $this->app->instance(TrainingFormatDraw::class, new TrainingFormatDraw(['ai_fundamentals' => [$format->value => 1]]));
    }
}
