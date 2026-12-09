<?php

declare(strict_types=1);

namespace Tests\Feature\AiTrack;

use App\Enums\ChallengeType;
use App\Enums\Level;
use App\Enums\Track;
use App\Enums\TrainingFormat;
use App\Jobs\GenerateConceptChallengeJob;
use App\Jobs\GeneratePullRequestJob;
use App\Repositories\TrainingSettingsRepository;
use App\Services\Challenges\TrainingFormatDraw;
use App\UseCases\Challenges\RequestNextTrainingItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\Support\ConceptChallengeExamples;
use Tests\TestCase;

class NextTrainingItemTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
        $settings = new TrainingSettingsRepository;
        $settings->switchTrack($settings->current(), Track::Ai);
    }

    public function test_a_concept_draw_offers_a_ready_concept_challenge_of_my_level(): void
    {
        $this->drawAlways(TrainingFormat::Concept);
        $ready = ConceptChallengeExamples::readyChallenge();

        $item = app(RequestNextTrainingItem::class)->execute();

        $this->assertSame([TrainingFormat::Concept, true], [$item->format, $ready->is($item->challenge)]);
    }

    public function test_a_scenario_draw_without_a_ready_one_generates_a_scenario_and_waits(): void
    {
        $this->drawAlways(TrainingFormat::Scenario);

        $item = app(RequestNextTrainingItem::class)->execute();

        $this->assertSame([TrainingFormat::Scenario, null], [$item->format, $item->challenge]);
        Queue::assertPushed(GenerateConceptChallengeJob::class, fn (GenerateConceptChallengeJob $job): bool => $job->type === ChallengeType::Scenario && $job->level === Level::AiFundamentals);
    }

    public function test_a_pull_request_draw_asks_for_an_ai_track_pull_request(): void
    {
        $this->drawAlways(TrainingFormat::PullRequest);

        $item = app(RequestNextTrainingItem::class)->execute();

        $this->assertSame([TrainingFormat::PullRequest, null], [$item->format, $item->pullRequest]);
        Queue::assertPushed(GeneratePullRequestJob::class, fn (GeneratePullRequestJob $job): bool => $job->target->track === Track::Ai);
    }

    public function test_waiting_keeps_asking_for_the_format_already_drawn(): void
    {
        $this->drawAlways(TrainingFormat::PullRequest);
        $ready = ConceptChallengeExamples::readyChallenge();

        $item = app(RequestNextTrainingItem::class)->execute(TrainingFormat::Concept);

        $this->assertTrue($ready->is($item->challenge));
    }

    public function test_the_concept_challenge_uses_the_difficulty_of_my_settings(): void
    {
        $this->drawAlways(TrainingFormat::Concept);
        $settings = new TrainingSettingsRepository;
        $settings->changeLevel($settings->current(), Level::AiApplied, 4);

        app(RequestNextTrainingItem::class)->execute();

        Queue::assertPushed(GenerateConceptChallengeJob::class, fn (GenerateConceptChallengeJob $job): bool => $job->difficulty === 4 && $job->level === Level::AiApplied);
    }

    public function test_the_concept_challenge_respects_my_focus_domains(): void
    {
        $this->drawAlways(TrainingFormat::Concept);
        $settings = new TrainingSettingsRepository;
        $settings->changeFocus($settings->current(), ['mcp']);

        app(RequestNextTrainingItem::class)->execute();

        Queue::assertPushed(GenerateConceptChallengeJob::class, fn (GenerateConceptChallengeJob $job): bool => $job->topic->domain === 'mcp');
    }

    private function drawAlways(TrainingFormat $format): void
    {
        $this->app->instance(TrainingFormatDraw::class, new TrainingFormatDraw(['ai_fundamentals' => [$format->value => 1], 'ai_applied' => [$format->value => 1]]));
    }
}
