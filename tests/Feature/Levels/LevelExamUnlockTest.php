<?php

declare(strict_types=1);

namespace Tests\Feature\Levels;

use App\Enums\LessonStatus;
use App\Enums\Level;
use App\Models\LevelExamAttempt;
use App\Models\Review;
use App\Models\TrainingSettings;
use App\Repositories\TrainingSettingsRepository;
use App\UseCases\Teaching\FindPendingLesson;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia;
use Tests\Support\LevelExamples;
use Tests\TestCase;

class LevelExamUnlockTest extends TestCase
{
    use RefreshDatabase;

    private TrainingSettings $settings;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
        config([
            'domains.main' => ['database' => ['indexes'], 'security' => ['idor']],
            'training.exam' => ['core_size' => 2, 'adaptive_size' => 1, 'core_difficulty' => 3, 'min_total' => 8.0, 'min_adaptive' => 7.0],
            'training.exam_unlock' => ['min_reviews' => 4, 'early_reviews' => 2, 'early_min_average' => 9.0],
            'teaching.consolidated_after_failures' => 99,
        ]);
        $this->settings = (new TrainingSettingsRepository)->current();
        $this->settings->update(['mode' => 'recommended', 'levels' => ['main' => 'dev_1'], 'difficulty' => 2]);
    }

    public function test_the_exam_unlocks_after_the_minimum_reviews_in_the_level(): void
    {
        LevelExamples::trainingReviews(Level::Dev1, [7, 7, 7, 7]);

        $this->get(route('level-exams.index'))->assertInertia(fn (AssertableInertia $page) => $page
            ->component('Levels/Exams')
            ->where('exam.state', 'unlocked')
            ->etc());
    }

    public function test_the_exam_unlocks_earlier_with_high_scores_in_the_first_reviews(): void
    {
        LevelExamples::trainingReviews(Level::Dev1, [9, 10]);

        $this->get(route('level-exams.index'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('exam.state', 'unlocked_early')
            ->etc());
    }

    public function test_before_it_unlocks_the_exam_can_be_requested_early(): void
    {
        $this->get(route('level-exams.index'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('exam.state', 'early')
            ->where('exam.startUrl', route('level-exams.store'))
            ->etc());

        $this->post(route('level-exams.store'));

        $this->assertTrue(LevelExamAttempt::query()->sole()->early);
    }

    public function test_an_unlocked_exam_is_not_early(): void
    {
        LevelExamples::trainingReviews(Level::Dev1, [7, 7, 7, 7]);

        $this->post(route('level-exams.store'));

        $this->assertFalse(LevelExamAttempt::query()->sole()->early);
    }

    public function test_passing_the_early_exam_promotes_right_away_without_the_reviews_of_the_level(): void
    {
        $this->takeExam(score: 9.0);

        $this->assertSame(Level::Dev2, $this->settings->fresh()->currentLevel());
    }

    public function test_failing_the_exam_asks_for_one_lesson_per_failed_topic(): void
    {
        $this->takeExam(score: 4.0);

        $this->assertSame(2, Review::query()->where('needs_lesson', true)->count());
    }

    public function test_the_reinforcement_lessons_come_before_the_next_pull_request(): void
    {
        $this->takeExam(score: 4.0);

        $this->assertNotNull(app(FindPendingLesson::class)->execute());
    }

    public function test_failing_the_exam_locks_it(): void
    {
        $this->takeExam(score: 4.0);

        $this->post(route('level-exams.store'));

        $this->assertSame(1, LevelExamAttempt::query()->count());
    }

    public function test_the_locked_exam_page_says_the_reinforcement_is_pending(): void
    {
        $this->takeExam(score: 4.0);

        $this->get(route('level-exams.index'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('exam.state', 'locked')
            ->etc());
    }

    public function test_the_exam_unlocks_again_when_every_reinforcement_lesson_is_mastered(): void
    {
        $this->takeExam(score: 4.0);

        $this->masterEveryReinforcementLesson();
        $this->post(route('level-exams.store'));

        $this->assertSame(2, LevelExamAttempt::query()->count());
    }

    public function test_the_exam_stays_locked_while_a_reinforcement_lesson_is_not_mastered(): void
    {
        $this->takeExam(score: 4.0);
        app(FindPendingLesson::class)->execute()->update(['status' => LessonStatus::Mastered]);

        $this->post(route('level-exams.store'));

        $this->assertSame(1, LevelExamAttempt::query()->count());
    }

    private function takeExam(float $score): void
    {
        LevelExamples::readyPullRequest('database', 'indexes', difficulty: 3);
        LevelExamples::readyPullRequest('security', 'idor', difficulty: 3);
        // The adaptive part has no weak topic yet: it draws one of the two topics.
        LevelExamples::readyPullRequest('security', 'idor', difficulty: 2);
        LevelExamples::readyPullRequest('database', 'indexes', difficulty: 2);
        $this->post(route('level-exams.store'));

        foreach (LevelExamAttempt::query()->sole()->items()->with('pullRequest')->get() as $item) {
            LevelExamples::evaluate($item->pullRequest, $score);
        }
    }

    /**
     * The failed exam asked for two lessons: the pending lesson finder opens one after the other.
     */
    private function masterEveryReinforcementLesson(): void
    {
        app(FindPendingLesson::class)->execute()->update(['status' => LessonStatus::Mastered]);
        app(FindPendingLesson::class)->execute()->update(['status' => LessonStatus::Mastered]);
    }
}
