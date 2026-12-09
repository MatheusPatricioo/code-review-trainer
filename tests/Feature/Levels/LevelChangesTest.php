<?php

declare(strict_types=1);

namespace Tests\Feature\Levels;

use App\Data\PullRequestTopic;
use App\Enums\DemotionReason;
use App\Enums\Level;
use App\Enums\LevelChangeReason;
use App\Enums\ReviewAction;
use App\Enums\ReviewStatus;
use App\Events\ReviewEvaluated;
use App\Models\LevelChange;
use App\Models\Review;
use App\Models\TrainingSettings;
use App\Repositories\PullRequestRepository;
use App\Repositories\TrainingSettingsRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia;
use Tests\Support\PullRequestExamples;
use Tests\Support\TeachingExamples;
use Tests\TestCase;

class LevelChangesTest extends TestCase
{
    use RefreshDatabase;

    private TrainingSettings $settings;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
        config([
            'training.demotion' => ['window' => 3, 'max_average' => 5.0, 'failed_lesson_rounds' => 3, 'stagnation_reviews' => 40, 'watch_reviews' => 2],
            'training.min_reviews_between_changes' => 4,
            'training.difficulty.after_demotion' => 3,
            'teaching.consolidated_after_failures' => 99,
        ]);
        $this->settings = (new TrainingSettingsRepository)->current();
        $this->settings->update(['mode' => 'recommended', 'levels' => ['main' => 'dev_2'], 'difficulty' => 4]);
    }

    public function test_a_demotion_criterion_first_lowers_the_difficulty_without_changing_the_level(): void
    {
        $this->evaluatedReviews(Level::Dev2, [4, 4, 4]);

        $this->assertSame([Level::Dev2, 1, DemotionReason::LowAverage], [$this->level(), $this->settings->fresh()->difficulty, $this->settings->fresh()->demotion_watch_reason]);
    }

    public function test_the_level_goes_down_when_the_criterion_still_holds_after_the_lower_difficulty(): void
    {
        $this->evaluatedReviews(Level::Dev2, [4, 4, 4, 4, 4]);

        $this->assertSame([Level::Dev1, 3], [$this->level(), $this->settings->fresh()->difficulty]);
    }

    public function test_the_demotion_is_recorded_with_its_reason(): void
    {
        $reviews = $this->evaluatedReviews(Level::Dev2, [4, 4, 4, 4, 4]);

        $change = LevelChange::query()->sole();
        $this->assertSame(
            [Level::Dev2, Level::Dev1, LevelChangeReason::Demotion, DemotionReason::LowAverage, end($reviews)->id],
            [$change->from_level, $change->to_level, $change->reason, $change->demotion_reason, $change->review_id],
        );
    }

    public function test_the_level_stays_when_the_lower_difficulty_solves_it(): void
    {
        $this->evaluatedReviews(Level::Dev2, [4, 4, 4, 9, 9]);

        $this->assertSame([Level::Dev2, null], [$this->level(), $this->settings->fresh()->demotion_watch_reason]);
    }

    public function test_nothing_changes_by_itself_in_the_manual_mode(): void
    {
        $this->settings->update(['mode' => 'manual']);

        $this->evaluatedReviews(Level::Dev2, [4, 4, 4, 4, 4]);

        $this->assertSame([Level::Dev2, 4], [$this->level(), $this->settings->fresh()->difficulty]);
    }

    public function test_reviews_of_a_lower_level_do_not_count(): void
    {
        $this->evaluatedReviews(Level::Dev1, [4, 4, 4, 4, 4]);

        $this->assertSame([Level::Dev2, null], [$this->level(), $this->settings->fresh()->demotion_watch_reason]);
    }

    public function test_reviews_from_before_entering_the_level_do_not_count(): void
    {
        $this->evaluatedReviews(Level::Dev2, [4, 4]);
        $this->settings->update(['level_started_at' => now()->addSecond()]);
        $this->travel(2)->seconds();

        $this->evaluatedReviews(Level::Dev2, [4]);

        $this->assertNull($this->settings->fresh()->demotion_watch_reason);
    }

    public function test_after_a_level_change_the_minimum_period_holds_the_next_change(): void
    {
        $this->settings->update(['level_started_at' => now()->subMinute()]);

        $this->evaluatedReviews(Level::Dev2, [4, 4, 4]);

        $this->assertNull($this->settings->fresh()->demotion_watch_reason);
    }

    public function test_after_the_minimum_period_the_criteria_count_again(): void
    {
        $this->settings->update(['level_started_at' => now()->subMinute()]);

        $this->evaluatedReviews(Level::Dev2, [4, 4, 4, 4]);

        $this->assertSame(DemotionReason::LowAverage, $this->settings->fresh()->demotion_watch_reason);
    }

    public function test_the_first_level_does_not_go_down(): void
    {
        $this->settings->update(['levels' => ['main' => 'dev_1']]);

        $this->evaluatedReviews(Level::Dev1, [4, 4, 4, 4, 4]);

        $this->assertSame([Level::Dev1, 0], [$this->level(), LevelChange::query()->count()]);
    }

    public function test_a_lesson_failed_three_rounds_starts_the_demotion_watch(): void
    {
        TeachingExamples::lesson(TeachingExamples::failedReview(), ['level' => 'dev_2', 'round' => 4]);

        $this->evaluatedReviews(Level::Dev2, [9]);

        $this->assertSame(DemotionReason::RepeatedLessonFailure, $this->settings->fresh()->demotion_watch_reason);
    }

    public function test_the_review_result_links_to_the_level_change_it_caused(): void
    {
        $reviews = $this->evaluatedReviews(Level::Dev2, [4, 4, 4, 4, 4]);

        $this->get(route('reviews.show', end($reviews)))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('result.levelChange.url', route('level-changes.show', LevelChange::query()->sole()))
            ->etc());
    }

    public function test_the_demotion_page_shows_the_reason_the_topics_to_reinforce_and_the_consolidated_summary(): void
    {
        $lesson = TeachingExamples::lesson(TeachingExamples::failedReview());
        TeachingExamples::mistakeSummary($lesson, ['consolidated' => true, 'lesson_id' => null, 'why_it_matters' => 'Você repete o mesmo erro de concorrência.']);
        $this->evaluatedReviews(Level::Dev2, [4, 4, 4, 4, 4]);

        $this->get(route('level-changes.show', LevelChange::query()->sole()))->assertInertia(fn (AssertableInertia $page) => $page
            ->component('Levels/LevelChange')
            ->where('kind', 'demotion')
            ->where('demotion.reason', 'Média baixa nos últimos PRs do nível')
            ->where('demotion.weakTopics.0.name', 'database / indexes')
            ->where('demotion.consolidatedSummary.whyItMatters', 'Você repete o mesmo erro de concorrência.')
            ->etc());
    }

    public function test_changing_the_level_in_the_settings_starts_the_level_again(): void
    {
        $this->put(route('settings.update'), ['mode' => 'recommended', 'level' => 'dev_3', 'difficulty' => 2]);

        $this->assertNotNull($this->settings->fresh()->level_started_at);
    }

    public function test_saving_the_settings_with_the_same_level_keeps_its_start(): void
    {
        $this->settings->update(['level_started_at' => '2026-12-01 10:00:00']);

        $this->put(route('settings.update'), ['mode' => 'manual', 'level' => 'dev_2', 'difficulty' => 2]);

        $this->assertSame('2026-12-01 10:00:00', $this->settings->fresh()->level_started_at->format('Y-m-d H:i:s'));
    }

    private function level(): Level
    {
        return $this->settings->fresh()->currentLevel();
    }

    /**
     * @param  list<float|int>  $scores
     * @return list<Review>
     */
    private function evaluatedReviews(Level $level, array $scores): array
    {
        $repository = new PullRequestRepository;
        $reviews = [];

        foreach ($scores as $score) {
            $pullRequest = $repository->create(PullRequestExamples::generated(topic: new PullRequestTopic('database', 'indexes'), level: $level), diff: '');
            $repository->markReady($pullRequest, 'groq/groq-model');
            $review = Review::query()->create([
                'pull_request_id' => $pullRequest->id,
                'action' => ReviewAction::RequestChanges,
                'consequence' => 'Orders lose their index.',
                'time_spent_seconds' => 300,
                'reference_time_seconds' => 300,
                'speed_ratio' => 1.0,
                'status' => ReviewStatus::Evaluated,
                'final_score' => (float) $score,
                'passed' => $score >= 7,
                'evaluated_at' => now(),
            ]);
            ReviewEvaluated::dispatch($review);
            $reviews[] = $review;
        }

        return $reviews;
    }
}
