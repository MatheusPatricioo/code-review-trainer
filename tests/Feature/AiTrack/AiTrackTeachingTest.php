<?php

declare(strict_types=1);

namespace Tests\Feature\AiTrack;

use App\Contracts\LlmClient;
use App\Enums\Level;
use App\Enums\Track;
use App\Models\Review;
use App\Repositories\TrainingSettingsRepository;
use App\UseCases\Teaching\ExplainLessonConcept;
use App\UseCases\Teaching\FindPendingLesson;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\Fakes\FakeLlmClient;
use Tests\Support\TeachingExamples;
use Tests\TestCase;

class AiTrackTeachingTest extends TestCase
{
    use RefreshDatabase;

    private TrainingSettingsRepository $settings;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
        $this->settings = new TrainingSettingsRepository;
    }

    public function test_a_failed_ai_pull_request_review_opens_an_ai_track_lesson(): void
    {
        $review = $this->failedReviewOf(Level::AiApplied);
        $this->switchTo(Track::Ai);

        $lesson = app(FindPendingLesson::class)->execute();

        $this->assertSame([$review->id, 'ai', 'ai_applied'], [$lesson?->review_id, $lesson?->track, $lesson?->level]);
    }

    public function test_an_ai_lesson_explains_at_the_depth_of_the_ai_level(): void
    {
        $llmClient = new FakeLlmClient;
        $this->app->instance(LlmClient::class, $llmClient);
        $lesson = TeachingExamples::lesson($this->failedReviewOf(Level::AiApplied), ['track' => 'ai', 'level' => 'ai_applied', 'domain' => 'tool_calling', 'topic' => 'validating tool arguments']);
        TeachingExamples::mistakeSummary($lesson);
        $llmClient->queueJsonResponse(TeachingExamples::explanationPayload());

        app(ExplainLessonConcept::class)->execute($lesson);

        $this->assertStringContainsString(Level::AiApplied->explanationDepth(), $llmClient->receivedRequests()[0]->systemPrompt);
    }

    public function test_a_pending_main_track_lesson_does_not_block_the_ai_track(): void
    {
        TeachingExamples::lesson(TeachingExamples::failedReview());
        $this->switchTo(Track::Ai);

        $this->assertNull(app(FindPendingLesson::class)->execute());
    }

    public function test_a_main_track_review_waiting_for_a_lesson_does_not_block_the_ai_track(): void
    {
        TeachingExamples::failedReview(['needs_lesson' => true]);
        $this->switchTo(Track::Ai);

        $this->assertNull(app(FindPendingLesson::class)->execute());
    }

    public function test_the_main_track_lesson_is_still_pending_when_coming_back(): void
    {
        $lesson = TeachingExamples::lesson(TeachingExamples::failedReview());
        $this->switchTo(Track::Ai);

        $this->switchTo(Track::Main);

        $this->assertTrue($lesson->is(app(FindPendingLesson::class)->execute()));
    }

    private function failedReviewOf(Level $level): Review
    {
        $review = TeachingExamples::failedReview(['needs_lesson' => true]);
        $review->pullRequest->update(['track' => $level->track(), 'level' => $level, 'domain' => 'tool_calling', 'topic' => 'validating tool arguments']);

        return $review->refresh();
    }

    private function switchTo(Track $track): void
    {
        $this->settings->switchTrack($this->settings->current(), $track);
    }
}
