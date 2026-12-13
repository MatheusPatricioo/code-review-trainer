<?php

declare(strict_types=1);

namespace Tests\Feature\Progress;

use App\Data\PullRequestTopic;
use App\Enums\Level;
use App\Enums\ReadingAttemptStatus;
use App\Enums\ReviewAction;
use App\Enums\ReviewStatus;
use App\Models\ReadingAttempt;
use App\Models\Review;
use App\Models\TopicProgress;
use App\Repositories\PullRequestRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Inertia\Testing\AssertableInertia;
use Tests\Support\PullRequestExamples;
use Tests\Support\ReadingExamples;
use Tests\TestCase;

class DashboardPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-08 10:00:00');

        $this->evaluatedReview('database', 'indexes', Level::Dev1, score: 8.0, evaluatedAt: '2026-12-07 10:00:00');
        $this->evaluatedReview('database', 'transactions', Level::Dev1, score: 6.0, evaluatedAt: '2026-12-08 09:00:00');
        $this->evaluatedReview('security', 'XSS', Level::Dev2, score: 4.0, evaluatedAt: '2026-10-01 10:00:00');
    }

    public function test_the_dashboard_counts_every_evaluated_review_without_filters(): void
    {
        $this->get(route('dashboard'))->assertInertia(fn (AssertableInertia $page) => $page
            ->component('Progress/Dashboard')
            ->where('summary.reviewCount', 3)
            ->etc());
    }

    public function test_the_domain_filter_keeps_only_that_domain(): void
    {
        $this->get(route('dashboard', ['domain' => 'database']))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('summary.reviewCount', 2)
            ->where('filter.domain', 'database')
            ->etc());
    }

    public function test_the_level_filter_keeps_only_that_level(): void
    {
        $this->get(route('dashboard', ['level' => 'dev_2']))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('summary.reviewCount', 1)
            ->where('filter.level', 'dev_2')
            ->etc());
    }

    public function test_the_period_filter_keeps_only_the_recent_reviews(): void
    {
        $this->get(route('dashboard', ['period' => '30']))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('summary.reviewCount', 2)
            ->where('filter.period', 30)
            ->etc());
    }

    public function test_the_track_filter_keeps_only_that_track(): void
    {
        $this->get(route('dashboard', ['track' => 'ai']))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('summary.reviewCount', 0)
            ->where('filter.track', 'ai')
            ->etc());
    }

    public function test_the_filters_change_the_score_chart(): void
    {
        $this->get(route('dashboard', ['domain' => 'security']))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('timeline', fn (Collection $timeline): bool => $timeline->pluck('score')->all() === [4])
            ->etc());
    }

    public function test_the_domain_chart_gets_the_average_score_of_each_domain(): void
    {
        $this->get(route('dashboard'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('domainScores', fn (Collection $scores): bool => $scores->pluck('averageScore', 'domain')->sortKeys()->all() === ['database' => 7, 'security' => 4])
            ->etc());
    }

    public function test_the_filter_options_list_the_levels_of_the_chosen_track(): void
    {
        $this->get(route('dashboard', ['track' => 'ai']))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('filterOptions.levels.0', ['value' => 'ai_fundamentals', 'label' => 'IA Fundamentos'])
            ->etc());
    }

    public function test_an_unknown_filter_value_is_refused(): void
    {
        $this->get(route('dashboard', ['period' => '45']))->assertSessionHasErrors('period');
    }

    public function test_the_dashboard_shows_the_training_streak(): void
    {
        $this->get(route('dashboard'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('summary.streakDays', 2)
            ->etc());
    }

    public function test_a_reading_exercise_also_counts_on_the_training_streak(): void
    {
        Carbon::setTestNow('2026-12-06 10:00:00');
        $this->readingAttempt(isCorrect: true, isWarmUp: true);
        Carbon::setTestNow('2026-12-08 10:00:00');

        $this->get(route('dashboard'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('summary.streakDays', 3)
            ->etc());
    }

    public function test_a_weak_topic_has_a_button_to_train_it(): void
    {
        TopicProgress::query()->create([
            'track' => 'main', 'level' => 'dev_1', 'domain' => 'database', 'topic' => 'transactions',
            'correct_count' => 0, 'wrong_count' => 2, 'average_score' => 3.5,
        ]);

        $this->get(route('dashboard'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('weakTopics.0', ['domain' => 'database', 'topic' => 'transactions', 'averageScore' => 3.5, 'correctCount' => 0, 'wrongCount' => 2])
            ->where('urls.newPullRequest', route('pull-requests.store'))
            ->etc());
    }

    public function test_the_dashboard_links_to_my_mistakes_and_to_a_new_pull_request(): void
    {
        $this->get(route('dashboard'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('urls.mistakes', route('mistakes.index'))
            ->where('urls.newPullRequest', route('pull-requests.store'))
            ->etc());
    }

    public function test_the_dashboard_works_without_any_review(): void
    {
        Review::query()->delete();

        $this->get(route('dashboard'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('summary.reviewCount', 0)
            ->where('timeline', [])
            ->etc());
    }

    public function test_the_dashboard_shows_the_reading_accuracy_without_warm_ups(): void
    {
        $this->readingAttempt(isCorrect: true, isWarmUp: false);
        $this->readingAttempt(isCorrect: false, isWarmUp: true);

        $this->get(route('dashboard'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('reading.byConstruct', [['name' => 'Laços e arrays', 'rate' => 1]])
            ->etc());
    }

    public function test_the_reading_accuracy_shows_the_exercise_type_by_its_screen_name(): void
    {
        $this->readingAttempt(isCorrect: true, isWarmUp: false);

        $this->get(route('dashboard'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('reading.byType', [['name' => 'Prever a saída', 'rate' => 1]])
            ->etc());
    }

    public function test_a_domain_filter_leaves_the_reading_exercises_out(): void
    {
        $this->readingAttempt(isCorrect: true, isWarmUp: false);

        $this->get(route('dashboard', ['domain' => 'database']))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('reading', null)
            ->etc());
    }

    private function evaluatedReview(string $domain, string $topic, Level $level, float $score, string $evaluatedAt): void
    {
        $repository = new PullRequestRepository;
        $pullRequest = $repository->create(PullRequestExamples::generated(topic: new PullRequestTopic($domain, $topic), level: $level), diff: '');
        $repository->markReady($pullRequest, 'groq/groq-model');

        Review::query()->create([
            'pull_request_id' => $pullRequest->id,
            'action' => ReviewAction::RequestChanges,
            'consequence' => 'Changes requested.',
            'time_spent_seconds' => 600,
            'reference_time_seconds' => 500,
            'speed_ratio' => 1.2,
            'status' => ReviewStatus::Evaluated,
            'issues_total' => 1,
            'issues_found' => 1,
            'detection_rate' => 1.0,
            'false_positive_count' => 0,
            'severity_accuracy' => 1.0,
            'verdict_correct' => true,
            'final_score' => $score,
            'passed' => $score >= 7.0,
            'evaluated_at' => $evaluatedAt,
        ]);
    }

    private function readingAttempt(bool $isCorrect, bool $isWarmUp): void
    {
        ReadingAttempt::query()->create([
            'reading_exercise_id' => ReadingExamples::storedExercise()->id,
            'answer' => 'answer',
            'is_correct' => $isCorrect,
            'duration_seconds' => 30,
            'is_warm_up' => $isWarmUp,
            'status' => ReadingAttemptStatus::Evaluated,
        ]);
    }
}
