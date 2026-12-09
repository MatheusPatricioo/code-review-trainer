<?php

declare(strict_types=1);

namespace Tests\Feature\Levels;

use App\Data\PullRequestTopic;
use App\Enums\ExamPart;
use App\Enums\Level;
use App\Enums\LevelExamStatus;
use App\Enums\ReviewAction;
use App\Enums\ReviewStatus;
use App\Enums\SnapshotOrigin;
use App\Events\ReviewEvaluated;
use App\Jobs\GeneratePullRequestJob;
use App\Models\LevelChange;
use App\Models\LevelExamAttempt;
use App\Models\LevelExamItem;
use App\Models\PullRequest;
use App\Models\Review;
use App\Models\SkillProfileSnapshot;
use App\Models\TopicProgress;
use App\Models\TrainingSettings;
use App\Repositories\PullRequestRepository;
use App\Repositories\TrainingSettingsRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia;
use Tests\Support\PullRequestExamples;
use Tests\Support\TeachingExamples;
use Tests\TestCase;

class LevelExamTest extends TestCase
{
    use RefreshDatabase;

    private TrainingSettings $settings;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
        config([
            'domains.main' => [
                'fundamentals' => ['edge cases'],
                'design' => ['coupling'],
                'database' => ['indexes', 'locks'],
                'security' => ['idor'],
                'ci_cd' => ['rollback'],
            ],
            'training.exam' => ['core_size' => 3, 'adaptive_size' => 2, 'core_difficulty' => 3, 'min_total' => 8.0, 'min_adaptive' => 7.0],
            'progress.weak_topics.min_reviews' => 2,
        ]);
        $this->settings = (new TrainingSettingsRepository)->current();
        $this->settings->update(['mode' => 'recommended', 'levels' => ['main' => 'dev_1'], 'difficulty' => 2]);
    }

    public function test_the_exam_always_has_the_same_size(): void
    {
        $this->post(route('level-exams.store'));

        $attempt = LevelExamAttempt::query()->sole();
        $this->assertSame([3, 2], [$this->itemsOf($attempt, ExamPart::Core)->count(), $this->itemsOf($attempt, ExamPart::Adaptive)->count()]);
    }

    public function test_the_core_covers_different_domains_at_the_fixed_difficulty(): void
    {
        $this->post(route('level-exams.store'));

        $core = $this->itemsOf(LevelExamAttempt::query()->sole(), ExamPart::Core);
        $this->assertSame([['fundamentals', 'design', 'database'], [3]], [$core->pluck('domain')->all(), $core->pluck('difficulty')->unique()->values()->all()]);
    }

    public function test_the_next_core_starts_with_the_domains_the_earlier_exams_left_out(): void
    {
        $this->post(route('level-exams.store'));
        LevelExamAttempt::query()->sole()->update(['status' => LevelExamStatus::Failed]);

        $this->post(route('level-exams.store'));

        $this->assertSame(['security', 'ci_cd', 'fundamentals'], $this->itemsOf(LevelExamAttempt::query()->latest('id')->first(), ExamPart::Core)->pluck('domain')->all());
    }

    public function test_the_adaptive_part_takes_my_weakest_topics_at_the_current_difficulty(): void
    {
        $this->topicProgress('security', 'idor', average: 3.0);
        $this->topicProgress('database', 'locks', average: 5.0);
        $this->topicProgress('design', 'coupling', average: 9.0);

        $this->post(route('level-exams.store'));

        $adaptive = $this->itemsOf(LevelExamAttempt::query()->sole(), ExamPart::Adaptive);
        $this->assertSame([['idor', 'locks'], [2]], [$adaptive->pluck('topic')->all(), $adaptive->pluck('difficulty')->unique()->values()->all()]);
    }

    public function test_the_adaptive_part_uses_the_topics_of_my_open_mistake_summaries(): void
    {
        $lesson = TeachingExamples::lesson(TeachingExamples::failedReview(), ['domain' => 'ci_cd', 'topic' => 'rollback']);
        TeachingExamples::mistakeSummary($lesson);

        $this->post(route('level-exams.store'));

        $this->assertContains('rollback', $this->itemsOf(LevelExamAttempt::query()->sole(), ExamPart::Adaptive)->pluck('topic')->all());
    }

    public function test_a_ready_pull_request_of_the_domain_and_difficulty_goes_into_the_core(): void
    {
        $pullRequest = $this->readyPullRequest('fundamentals', 'edge cases', difficulty: 3);

        $this->post(route('level-exams.store'));

        $this->assertSame($pullRequest->id, LevelExamItem::query()->where('domain', 'fundamentals')->sole()->pull_request_id);
    }

    public function test_a_pull_request_of_another_difficulty_does_not_go_into_the_core(): void
    {
        $this->readyPullRequest('fundamentals', 'edge cases', difficulty: 2);

        $this->post(route('level-exams.store'));

        $this->assertNull(LevelExamItem::query()->where('domain', 'fundamentals')->sole()->pull_request_id);
    }

    public function test_a_pull_request_of_an_earlier_exam_is_not_used_again(): void
    {
        $this->readyPullRequest('fundamentals', 'edge cases', difficulty: 3);
        $this->post(route('level-exams.store'));
        LevelExamAttempt::query()->sole()->update(['status' => LevelExamStatus::Failed]);

        $this->post(route('level-exams.store'));

        $this->assertSame(1, LevelExamItem::query()->whereNotNull('pull_request_id')->count());
    }

    public function test_a_missing_pull_request_is_generated_for_the_item(): void
    {
        $this->post(route('level-exams.store'));

        Queue::assertPushed(GeneratePullRequestJob::class, fn (GeneratePullRequestJob $job): bool => $job->target->topic->domain === 'fundamentals' && $job->target->difficulty === 3);
    }

    public function test_the_exam_page_lists_its_pull_requests_with_the_part_and_the_domain(): void
    {
        $this->post(route('level-exams.store'));
        $attempt = LevelExamAttempt::query()->sole();
        $firstItem = $attempt->items()->orderBy('position')->first();

        $this->get(route('level-exams.show', $attempt))->assertInertia(fn (AssertableInertia $page) => $page
            ->has('items', $attempt->items()->count())
            ->where('items.0.part', $firstItem->part->label())
            ->where('items.0.domain', $firstItem->domain)
            ->where('items.0.score', '—')
            ->etc());
    }

    public function test_the_exam_page_waits_while_the_pull_requests_are_generated(): void
    {
        $this->post(route('level-exams.store'));

        $this->get(route('level-exams.show', LevelExamAttempt::query()->sole()))->assertInertia(fn (AssertableInertia $page) => $page
            ->component('Levels/Exam')
            ->where('progress.preparing', true)
            ->etc());
    }

    public function test_starting_while_an_exam_is_in_progress_opens_the_same_exam(): void
    {
        $this->post(route('level-exams.store'));
        $this->post(route('level-exams.store'));

        $this->assertSame(1, LevelExamAttempt::query()->count());
    }

    public function test_the_usual_training_does_not_take_a_pull_request_reserved_for_the_exam(): void
    {
        $this->settings->update(['difficulty' => 3]);
        $this->readyPullRequest('fundamentals', 'edge cases', difficulty: 3);
        $this->post(route('level-exams.store'));

        $this->post(route('pull-requests.store'))->assertRedirect(route('pull-requests.waiting'));
    }

    public function test_a_failed_exam_review_does_not_open_a_lesson(): void
    {
        $item = $this->examWithEveryPullRequestReady()->items()->first();

        $review = $this->evaluate($item->pullRequest, 3.0);

        $this->assertFalse((bool) $review->fresh()->needs_lesson);
    }

    public function test_an_exam_review_does_not_change_the_difficulty(): void
    {
        $attempt = $this->examWithEveryPullRequestReady();

        $this->evaluate($attempt->items[0]->pullRequest, 3.0);
        $this->evaluate($attempt->items[1]->pullRequest, 3.0);

        $this->assertSame(2, $this->settings->fresh()->difficulty);
    }

    public function test_the_exam_ends_with_the_core_adaptive_and_total_scores(): void
    {
        $attempt = $this->examWithEveryPullRequestReady();

        $this->evaluateEveryItem($attempt, core: 9.0, adaptive: 8.0);

        $attempt->refresh();
        $this->assertEquals([LevelExamStatus::Passed, 9.0, 8.0, 8.6], [$attempt->status, $attempt->core_score, $attempt->adaptive_score, $attempt->total_score]);
    }

    public function test_passing_the_exam_promotes_in_the_recommended_mode(): void
    {
        $attempt = $this->examWithEveryPullRequestReady();

        $this->evaluateEveryItem($attempt, core: 9.0, adaptive: 8.0);

        $this->assertSame([Level::Dev2, $attempt->id], [$this->settings->fresh()->currentLevel(), LevelChange::query()->sole()->level_exam_attempt_id]);
    }

    public function test_failing_the_exam_keeps_the_level_and_lists_the_failed_topics(): void
    {
        $attempt = $this->examWithEveryPullRequestReady();

        $this->evaluateEveryItem($attempt, core: 9.0, adaptive: 5.0);

        $attempt->refresh();
        $this->assertSame([LevelExamStatus::Failed, Level::Dev1], [$attempt->status, $this->settings->fresh()->currentLevel()]);
        $this->assertNotEmpty($attempt->failed_topics);
    }

    public function test_a_passed_exam_saves_a_level_exam_snapshot(): void
    {
        $attempt = $this->examWithEveryPullRequestReady();

        $this->evaluateEveryItem($attempt, core: 9.0, adaptive: 8.0);

        $this->assertSame(1, SkillProfileSnapshot::query()->where('origin', SnapshotOrigin::LevelExam)->count());
    }

    public function test_a_failed_exam_also_saves_a_level_exam_snapshot(): void
    {
        $attempt = $this->examWithEveryPullRequestReady();

        $this->evaluateEveryItem($attempt, core: 9.0, adaptive: 5.0);

        $this->assertSame(1, SkillProfileSnapshot::query()->where('origin', SnapshotOrigin::LevelExam)->count());
    }

    public function test_passing_in_the_manual_mode_does_not_promote_by_itself(): void
    {
        $this->settings->update(['mode' => 'manual']);
        $attempt = $this->examWithEveryPullRequestReady();

        $this->evaluateEveryItem($attempt, core: 9.0, adaptive: 8.0);

        $this->assertSame(Level::Dev1, $this->settings->fresh()->currentLevel());
    }

    public function test_after_passing_in_the_manual_mode_i_can_move_up_myself(): void
    {
        $this->settings->update(['mode' => 'manual']);
        $attempt = $this->examWithEveryPullRequestReady();
        $this->evaluateEveryItem($attempt, core: 9.0, adaptive: 8.0);

        $this->post(route('level-exams.promote', $attempt))->assertRedirect(route('level-changes.show', LevelChange::query()->sole()));

        $this->assertSame(Level::Dev2, $this->settings->fresh()->currentLevel());
    }

    public function test_a_failed_exam_cannot_be_used_to_move_up(): void
    {
        $this->settings->update(['mode' => 'manual']);
        $attempt = $this->examWithEveryPullRequestReady();
        $this->evaluateEveryItem($attempt, core: 9.0, adaptive: 5.0);

        $this->post(route('level-exams.promote', $attempt));

        $this->assertSame(Level::Dev1, $this->settings->fresh()->currentLevel());
    }

    public function test_the_result_compares_only_the_core_score_with_the_exam_before(): void
    {
        LevelExamAttempt::query()->create([
            'track' => 'main', 'level' => 'dev_1', 'status' => LevelExamStatus::Failed,
            'core_score' => 7.0, 'adaptive_score' => 2.0, 'total_score' => 5.0, 'failed_topics' => [], 'finished_at' => now()->subDay(),
        ]);
        $attempt = $this->examWithEveryPullRequestReady();

        $this->evaluateEveryItem($attempt, core: 8.5, adaptive: 9.0);

        $this->get(route('level-exams.show', $attempt))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('result.evolution', '+1,5')
            ->etc());
    }

    public function test_the_review_result_of_an_exam_pull_request_goes_back_to_the_exam(): void
    {
        $attempt = $this->examWithEveryPullRequestReady();

        $review = $this->evaluate($attempt->items[0]->pullRequest, 9.0);

        $this->get(route('reviews.show', $review))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('result.nextStep', ['kind' => 'exam', 'url' => route('level-exams.show', $attempt)])
            ->etc());
    }

    private function examWithEveryPullRequestReady(): LevelExamAttempt
    {
        foreach (['fundamentals' => 'edge cases', 'design' => 'coupling', 'database' => 'indexes'] as $domain => $topic) {
            $this->readyPullRequest($domain, $topic, difficulty: 3);
        }

        $this->readyPullRequest('security', 'idor', difficulty: 2);
        $this->readyPullRequest('database', 'locks', difficulty: 2);
        $this->topicProgress('security', 'idor', average: 3.0);
        $this->topicProgress('database', 'locks', average: 5.0);

        $this->post(route('level-exams.store'));

        return LevelExamAttempt::query()->with('items.pullRequest')->latest('id')->firstOrFail();
    }

    private function evaluateEveryItem(LevelExamAttempt $attempt, float $core, float $adaptive): void
    {
        foreach ($attempt->items as $item) {
            $this->evaluate($item->pullRequest, $item->part === ExamPart::Core ? $core : $adaptive);
        }
    }

    private function evaluate(PullRequest $pullRequest, float $score): Review
    {
        $review = Review::query()->create([
            'pull_request_id' => $pullRequest->id,
            'action' => ReviewAction::RequestChanges,
            'consequence' => 'Orders lose their index.',
            'time_spent_seconds' => 300,
            'reference_time_seconds' => 300,
            'speed_ratio' => 1.0,
            'status' => ReviewStatus::Evaluated,
            'final_score' => $score,
            'passed' => $score >= 7,
            'evaluated_at' => now(),
        ]);
        ReviewEvaluated::dispatch($review);

        return $review;
    }

    /**
     * @return Collection<int, LevelExamItem>
     */
    private function itemsOf(LevelExamAttempt $attempt, ExamPart $part): Collection
    {
        return $attempt->items()->where('part', $part)->orderBy('position')->get();
    }

    private function readyPullRequest(string $domain, string $topic, int $difficulty): PullRequest
    {
        $repository = new PullRequestRepository;
        $pullRequest = $repository->create(PullRequestExamples::generated(topic: new PullRequestTopic($domain, $topic), level: Level::Dev1), diff: '');
        $pullRequest->update(['difficulty' => $difficulty]);
        $repository->markReady($pullRequest, 'groq/groq-model');

        return $pullRequest;
    }

    private function topicProgress(string $domain, string $topic, float $average): void
    {
        TopicProgress::query()->create([
            'track' => 'main', 'level' => 'dev_1', 'domain' => $domain, 'topic' => $topic,
            'correct_count' => 1, 'wrong_count' => 1, 'average_score' => $average, 'mastered' => false,
        ]);
    }
}
