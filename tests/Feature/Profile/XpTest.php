<?php

declare(strict_types=1);

namespace Tests\Feature\Profile;

use App\Enums\ExamAvailability;
use App\Enums\Level;
use App\Enums\LevelExamStatus;
use App\Enums\ReviewAction;
use App\Enums\Track;
use App\Enums\XpReason;
use App\Enums\XpSource;
use App\Events\ExerciseAnswered;
use App\Events\LessonMastered;
use App\Events\LevelExamConcluded;
use App\Events\ReviewEvaluated;
use App\Models\LevelExamAttempt;
use App\Models\TrainingSettings;
use App\Models\XpTransaction;
use App\Repositories\TrainingSettingsRepository;
use App\UseCases\Levels\FindLevelExamStatus;
use App\UseCases\Profile\FindXpBar;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia;
use Tests\Support\LevelExamples;
use Tests\Support\TeachingExamples;
use Tests\TestCase;

class XpTest extends TestCase
{
    use RefreshDatabase;

    private TrainingSettings $settings;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
        config([
            'xp.review' => ['pass_from' => 7.0, 'neutral_from' => 5.0, 'gain_min' => 20, 'gain_max' => 50, 'loss' => 20],
            'xp.difficulty' => ['gain_increase_per_step' => 0.0, 'loss_reduction_per_step' => 0.0],
            'xp.bonuses' => ['clean_approval' => 10, 'exercise_solved' => 5, 'lesson_mastered' => 30, 'level_exam_passed' => 100],
            'xp.bar_size.dev_1' => 100,
            // Keeps the automatic level changes out of the way: these tests only look at XP.
            'training.demotion.window' => 1000,
            'training.promotion.window' => 1000,
        ]);
        $this->settings = (new TrainingSettingsRepository)->current();
        $this->settings->update(['mode' => 'manual', 'levels' => ['main' => 'dev_1'], 'difficulty' => 1]);
    }

    public function test_an_evaluated_review_records_its_xp_with_the_reason(): void
    {
        $review = LevelExamples::evaluate(LevelExamples::readyPullRequest(), 7.0);

        $transaction = XpTransaction::query()->sole();
        $this->assertSame([XpSource::Review, $review->id, 20, XpReason::ReviewPassed, 20], [
            $transaction->source, $transaction->source_id, $transaction->amount, $transaction->reason, $transaction->balance_after,
        ]);
    }

    public function test_a_neutral_review_is_recorded_with_zero_xp(): void
    {
        LevelExamples::evaluate(LevelExamples::readyPullRequest(), 6.0);

        $this->assertSame([0, XpReason::ReviewNeutral], [XpTransaction::query()->sole()->amount, XpTransaction::query()->sole()->reason]);
    }

    public function test_a_failed_review_takes_xp_from_the_balance(): void
    {
        LevelExamples::evaluate(LevelExamples::readyPullRequest(), 10.0);
        LevelExamples::evaluate(LevelExamples::readyPullRequest(), 3.0);

        $this->assertSame(30, app(FindXpBar::class)->execute()->balance);
    }

    public function test_the_xp_never_goes_below_zero(): void
    {
        LevelExamples::evaluate(LevelExamples::readyPullRequest(), 3.0);

        $this->assertSame(0, app(FindXpBar::class)->execute()->balance);
    }

    public function test_the_review_difficulty_changes_the_xp(): void
    {
        config(['xp.difficulty.gain_increase_per_step' => 0.10]);

        LevelExamples::evaluate(LevelExamples::readyPullRequest(difficulty: 3), 7.0);

        $this->assertSame(24, XpTransaction::query()->sole()->amount);
    }

    public function test_approving_a_clean_pull_request_without_false_positives_gives_the_bonus(): void
    {
        $pullRequest = LevelExamples::readyPullRequest();
        $pullRequest->update(['has_issues' => false]);
        $review = LevelExamples::evaluate($pullRequest, 7.0);
        $review->update(['action' => ReviewAction::ApproveAndMerge, 'false_positive_count' => 0]);
        XpTransaction::query()->delete();

        ReviewEvaluated::dispatch($review->refresh());

        $this->assertSame([30, 10], [XpTransaction::query()->sole()->amount, XpTransaction::query()->sole()->bonus]);
    }

    public function test_the_same_review_gives_xp_only_once(): void
    {
        $review = LevelExamples::evaluate(LevelExamples::readyPullRequest(), 7.0);

        ReviewEvaluated::dispatch($review);

        $this->assertSame(1, XpTransaction::query()->count());
    }

    public function test_the_xp_starts_again_at_a_new_level(): void
    {
        LevelExamples::evaluate(LevelExamples::readyPullRequest(), 10.0);
        $this->travel(1)->minutes();

        (new TrainingSettingsRepository)->changeLevel($this->settings->fresh(), Level::Dev2, 1);

        $this->assertSame(0, app(FindXpBar::class)->execute()->balance);
    }

    public function test_losing_xp_never_demotes(): void
    {
        LevelExamples::evaluate(LevelExamples::readyPullRequest(), 1.0);
        LevelExamples::evaluate(LevelExamples::readyPullRequest(), 1.0);

        $this->assertSame(Level::Dev1, $this->settings->fresh()->currentLevel());
    }

    public function test_a_solved_exercise_gives_xp(): void
    {
        $exercise = TeachingExamples::exercise(TeachingExamples::lesson(TeachingExamples::failedReview()), ['is_correct' => true]);
        XpTransaction::query()->delete();

        ExerciseAnswered::dispatch($exercise);

        $this->assertSame([XpSource::Exercise, 5], [XpTransaction::query()->sole()->source, XpTransaction::query()->sole()->amount]);
    }

    public function test_a_wrong_exercise_does_not_take_xp(): void
    {
        $exercise = TeachingExamples::exercise(TeachingExamples::lesson(TeachingExamples::failedReview()), ['is_correct' => false]);
        XpTransaction::query()->delete();

        ExerciseAnswered::dispatch($exercise);

        $this->assertSame(0, XpTransaction::query()->count());
    }

    public function test_a_mastered_lesson_gives_the_bonus(): void
    {
        $lesson = TeachingExamples::lesson(TeachingExamples::failedReview());
        XpTransaction::query()->delete();

        LessonMastered::dispatch($lesson);

        $this->assertSame([XpSource::Lesson, 30], [XpTransaction::query()->sole()->source, XpTransaction::query()->sole()->amount]);
    }

    public function test_a_passed_level_exam_gives_the_big_bonus(): void
    {
        LevelExamConcluded::dispatch($this->finishedExam(LevelExamStatus::Passed));

        $this->assertSame([XpReason::LevelExamPassed, 100], [XpTransaction::query()->sole()->reason, XpTransaction::query()->sole()->amount]);
    }

    public function test_a_failed_level_exam_does_not_take_xp(): void
    {
        LevelExamples::evaluate(LevelExamples::readyPullRequest(), 10.0);

        LevelExamConcluded::dispatch($this->finishedExam(LevelExamStatus::Failed));

        $this->assertSame(50, app(FindXpBar::class)->execute()->balance);
    }

    public function test_an_exam_review_does_not_change_the_xp(): void
    {
        $pullRequest = LevelExamples::readyPullRequest();
        $this->finishedExam(LevelExamStatus::InProgress)->items()->create([
            'part' => 'core', 'position' => 1, 'domain' => 'database', 'topic' => 'indexes', 'difficulty' => 3, 'pull_request_id' => $pullRequest->id,
        ]);

        LevelExamples::evaluate($pullRequest, 2.0);

        $this->assertSame(0, XpTransaction::query()->count());
    }

    public function test_a_full_bar_unlocks_the_level_exam(): void
    {
        LevelExamples::evaluate(LevelExamples::readyPullRequest(), 10.0);
        LevelExamples::evaluate(LevelExamples::readyPullRequest(), 10.0);

        $this->assertSame(ExamAvailability::Unlocked, app(FindLevelExamStatus::class)->execute()->availability);
    }

    public function test_a_bar_that_is_not_full_does_not_unlock_the_level_exam(): void
    {
        LevelExamples::evaluate(LevelExamples::readyPullRequest(), 10.0);

        $this->assertSame(ExamAvailability::EarlyRequestOnly, app(FindLevelExamStatus::class)->execute()->availability);
    }

    public function test_the_ai_track_bar_has_the_size_of_its_level(): void
    {
        config(['xp.bar_size.ai_fundamentals' => 300]);
        $repository = new TrainingSettingsRepository;

        $repository->switchTrack($repository->current(), Track::Ai);

        $this->assertSame([Level::AiFundamentals, 300, 0], [app(FindXpBar::class)->execute()->level, app(FindXpBar::class)->execute()->size, app(FindXpBar::class)->execute()->balance]);
    }

    public function test_the_review_result_shows_the_xp_gained(): void
    {
        $review = LevelExamples::evaluate(LevelExamples::readyPullRequest(), 7.0);

        $this->get(route('reviews.show', $review))->assertInertia(fn (AssertableInertia $page) => $page->where('result.xp.amount', 20)->etc());
    }

    public function test_the_review_result_shows_a_neutral_review(): void
    {
        $review = LevelExamples::evaluate(LevelExamples::readyPullRequest(), 6.0);

        $this->get(route('reviews.show', $review))->assertInertia(fn (AssertableInertia $page) => $page->where('result.xp.amount', 0)->etc());
    }

    public function test_the_review_result_shows_the_xp_lost(): void
    {
        LevelExamples::evaluate(LevelExamples::readyPullRequest(), 10.0);
        $review = LevelExamples::evaluate(LevelExamples::readyPullRequest(), 3.0);

        $this->get(route('reviews.show', $review))->assertInertia(fn (AssertableInertia $page) => $page->where('result.xp.amount', -20)->etc());
    }

    public function test_the_neutral_theme_shows_the_progress_percentage(): void
    {
        LevelExamples::evaluate(LevelExamples::readyPullRequest(), 7.0);

        $this->get(route('dashboard'))->assertInertia(fn (AssertableInertia $page) => $page->where('player.theme', 'neutral')->where('player.xp.percent', 20)->etc());
    }

    public function test_the_rpg_mode_shows_the_xp_numbers_and_the_next_title(): void
    {
        LevelExamples::evaluate(LevelExamples::readyPullRequest(), 7.0);
        $this->put(route('profile.theme'), ['theme' => 'rpg']);

        $this->get(route('dashboard'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('player.theme', 'rpg')
            ->where('player.xp.balance', 20)
            ->where('player.xp.size', 100)
            ->where('player.nextTitle', fn (?Collection $nextTitle): bool => $nextTitle !== null)
            ->etc());
    }

    public function test_the_dashboard_draws_the_xp_chart(): void
    {
        LevelExamples::evaluate(LevelExamples::readyPullRequest(), 7.0);

        $this->get(route('dashboard'))->assertInertia(fn (AssertableInertia $page) => $page->where('xpHistory.0.balance', 20)->etc());
    }

    private function finishedExam(LevelExamStatus $status): LevelExamAttempt
    {
        return LevelExamAttempt::query()->create(['track' => 'main', 'level' => 'dev_1', 'status' => $status, 'early' => false]);
    }
}
