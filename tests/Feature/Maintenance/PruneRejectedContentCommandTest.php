<?php

declare(strict_types=1);

namespace Tests\Feature\Maintenance;

use App\Enums\ExerciseStatus;
use App\Enums\PullRequestStatus;
use App\Enums\ReadingExerciseStatus;
use App\Models\ConceptChallenge;
use App\Models\Exercise;
use App\Models\PullRequest;
use App\Models\ReadingExercise;
use App\Repositories\PullRequestRepository;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\Support\ConceptChallengeExamples;
use Tests\Support\PullRequestExamples;
use Tests\Support\ReadingExamples;
use Tests\Support\TeachingExamples;
use Tests\TestCase;

class PruneRejectedContentCommandTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
    }

    public function test_an_old_rejected_pull_request_is_deleted(): void
    {
        $pullRequest = $this->rejectedPullRequest(daysAgo: 31);

        $this->artisan('content:prune-rejected')->assertSuccessful();

        $this->assertModelMissing($pullRequest);
    }

    public function test_a_recent_rejected_pull_request_is_kept_to_read_its_reason(): void
    {
        $pullRequest = $this->rejectedPullRequest(daysAgo: 5);

        $this->artisan('content:prune-rejected')->assertSuccessful();

        $this->assertModelExists($pullRequest);
    }

    public function test_a_rejected_pull_request_with_a_review_is_kept(): void
    {
        $review = TeachingExamples::failedReview();
        $review->pullRequest->forceFill(['status' => PullRequestStatus::Rejected, 'updated_at' => now()->subDays(40)])->saveQuietly();

        $this->artisan('content:prune-rejected')->assertSuccessful();

        $this->assertModelExists($review->pullRequest);
    }

    public function test_an_old_ready_pull_request_is_kept(): void
    {
        $pullRequest = $this->rejectedPullRequest(daysAgo: 40);
        $pullRequest->forceFill(['status' => PullRequestStatus::Ready])->saveQuietly();

        $this->artisan('content:prune-rejected')->assertSuccessful();

        $this->assertModelExists($pullRequest);
    }

    public function test_old_rejected_exercises_and_challenges_are_deleted(): void
    {
        $reading = ReadingExamples::storedExercise(['status' => ReadingExerciseStatus::Rejected]);
        $lessonExercise = TeachingExamples::exercise(TeachingExamples::lesson(TeachingExamples::failedReview()), ['status' => ExerciseStatus::Rejected]);
        $challenge = ConceptChallengeExamples::readyChallenge(['status' => PullRequestStatus::Rejected]);
        $this->age([$reading, $lessonExercise, $challenge], daysAgo: 31);

        $this->artisan('content:prune-rejected')->assertSuccessful();

        $this->assertModelMissing($reading);
        $this->assertModelMissing($lessonExercise);
        $this->assertModelMissing($challenge);
    }

    public function test_the_age_limit_can_be_changed(): void
    {
        $pullRequest = $this->rejectedPullRequest(daysAgo: 5);

        $this->artisan('content:prune-rejected', ['--days' => 3])->assertSuccessful();

        $this->assertModelMissing($pullRequest);
    }

    public function test_the_cleanup_runs_every_week(): void
    {
        $commands = collect(app(Schedule::class)->events())->map(fn (Event $event): string => (string) $event->command);

        $this->assertTrue($commands->contains(fn (string $command): bool => str_contains($command, 'content:prune-rejected')));
    }

    private function rejectedPullRequest(int $daysAgo): PullRequest
    {
        $repository = new PullRequestRepository;
        $pullRequest = $repository->create(PullRequestExamples::generated(), diff: '');
        $repository->markRejected($pullRequest, 'groq/groq-model', 'The validator found another problem.');
        $this->age([$pullRequest], $daysAgo);

        return $pullRequest;
    }

    /**
     * @param  list<PullRequest|ReadingExercise|Exercise|ConceptChallenge>  $models
     */
    private function age(array $models, int $daysAgo): void
    {
        foreach ($models as $model) {
            $model->forceFill(['updated_at' => now()->subDays($daysAgo)])->saveQuietly();
        }
    }
}
