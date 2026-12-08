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
        $this->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('dashboard', fn ($dashboard): bool => $dashboard->totals->reviewCount === 3);
    }

    public function test_the_domain_filter_keeps_only_that_domain(): void
    {
        $this->get(route('dashboard', ['domain' => 'database']))
            ->assertViewHas('dashboard', fn ($dashboard): bool => $dashboard->totals->reviewCount === 2);
    }

    public function test_the_level_filter_keeps_only_that_level(): void
    {
        $this->get(route('dashboard', ['level' => 'dev_2']))
            ->assertViewHas('dashboard', fn ($dashboard): bool => $dashboard->totals->reviewCount === 1);
    }

    public function test_the_period_filter_keeps_only_the_recent_reviews(): void
    {
        $this->get(route('dashboard', ['period' => '30']))
            ->assertViewHas('dashboard', fn ($dashboard): bool => $dashboard->totals->reviewCount === 2);
    }

    public function test_the_track_filter_keeps_only_that_track(): void
    {
        $this->get(route('dashboard', ['track' => 'ai']))
            ->assertViewHas('dashboard', fn ($dashboard): bool => $dashboard->totals->reviewCount === 0);
    }

    public function test_the_filters_change_the_score_chart(): void
    {
        $this->get(route('dashboard', ['domain' => 'security']))
            ->assertViewHas('charts', fn (array $charts): bool => $charts['timeline']['scores'] === [4.0]);
    }

    public function test_an_unknown_filter_value_is_refused(): void
    {
        $this->get(route('dashboard', ['period' => '45']))->assertSessionHasErrors('period');
    }

    public function test_the_dashboard_shows_the_training_streak(): void
    {
        $this->get(route('dashboard'))->assertViewHas('dashboard', fn ($dashboard): bool => $dashboard->streakDays === 2);
    }

    public function test_a_reading_exercise_also_counts_on_the_training_streak(): void
    {
        Carbon::setTestNow('2026-12-06 10:00:00');
        $this->readingAttempt(isCorrect: true, isWarmUp: true);
        Carbon::setTestNow('2026-12-08 10:00:00');

        $this->get(route('dashboard'))->assertViewHas('dashboard', fn ($dashboard): bool => $dashboard->streakDays === 3);
    }

    public function test_a_weak_topic_has_a_button_to_train_it(): void
    {
        TopicProgress::query()->create([
            'track' => 'main', 'level' => 'dev_1', 'domain' => 'database', 'topic' => 'transactions',
            'correct_count' => 0, 'wrong_count' => 2, 'average_score' => 3.5,
        ]);

        $this->get(route('dashboard'))
            ->assertSee('Treinar este tópico')
            ->assertSee('name="topic" value="transactions"', escape: false);
    }

    public function test_the_dashboard_links_to_my_mistakes_and_to_a_new_pull_request(): void
    {
        $this->get(route('dashboard'))
            ->assertSee(route('mistakes.index'), escape: false)
            ->assertSee('Novo PR');
    }

    public function test_the_dashboard_works_without_any_review(): void
    {
        Review::query()->delete();

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Nenhum review avaliado');
    }

    public function test_the_dashboard_shows_the_reading_accuracy_without_warm_ups(): void
    {
        $this->readingAttempt(isCorrect: true, isWarmUp: false);
        $this->readingAttempt(isCorrect: false, isWarmUp: true);

        $this->get(route('dashboard'))
            ->assertViewHas('dashboard', fn ($dashboard): bool => $dashboard->readingStatistics->accuracyByConstruct === ['loops_and_arrays' => 1.0]);
    }

    public function test_a_domain_filter_leaves_the_reading_exercises_out(): void
    {
        $this->readingAttempt(isCorrect: true, isWarmUp: false);

        $this->get(route('dashboard', ['domain' => 'database']))
            ->assertViewHas('dashboard', fn ($dashboard): bool => $dashboard->readingStatistics->accuracyByConstruct === []);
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
