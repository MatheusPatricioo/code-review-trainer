<?php

declare(strict_types=1);

namespace Tests\Feature\Profile;

use App\Enums\ExamPart;
use App\Enums\LevelExamStatus;
use App\Enums\ReadingAttemptStatus;
use App\Enums\SkillArea;
use App\Enums\SnapshotOrigin;
use App\Models\LevelExamAttempt;
use App\Models\ReadingAttempt;
use App\Models\SkillProfileSnapshot;
use App\UseCases\Profile\SaveSkillProfileSnapshot;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\Support\LevelExamples;
use Tests\Support\ReadingExamples;
use Tests\TestCase;

class SkillSnapshotsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
    }

    public function test_an_evaluated_review_saves_a_regular_snapshot(): void
    {
        LevelExamples::evaluate(LevelExamples::readyPullRequest(domain: 'security'), 8.0);

        $this->assertSame(SnapshotOrigin::Regular, SkillProfileSnapshot::query()->sole()->origin);
    }

    public function test_the_snapshot_has_the_review_score_in_its_area(): void
    {
        LevelExamples::evaluate(LevelExamples::readyPullRequest(domain: 'security'), 8.0);

        $this->assertSame(80, SkillProfileSnapshot::query()->sole()->profile()->valueOf(SkillArea::Security));
    }

    public function test_a_level_exam_review_weighs_more_in_the_current_profile(): void
    {
        $examPullRequest = LevelExamples::readyPullRequest(domain: 'security');
        $attempt = LevelExamAttempt::query()->create(['track' => 'main', 'level' => 'dev_1', 'status' => LevelExamStatus::InProgress, 'early' => false]);
        $attempt->items()->create([
            'part' => ExamPart::Core, 'position' => 1, 'domain' => 'security', 'topic' => 'indexes', 'difficulty' => 3, 'pull_request_id' => $examPullRequest->id,
        ]);
        LevelExamples::evaluate($examPullRequest, 9.0);
        LevelExamples::evaluate(LevelExamples::readyPullRequest(domain: 'security'), 6.0);

        $this->assertSame(80, app(SaveSkillProfileSnapshot::class)->current()->valueOf(SkillArea::Security));
    }

    public function test_the_current_profile_counts_evaluated_reading_answers_in_fundamentals(): void
    {
        $exercise = ReadingExamples::storedExercise();
        ReadingAttempt::query()->create([
            'reading_exercise_id' => $exercise->id,
            'answer' => '3',
            'is_correct' => true,
            'duration_seconds' => 30,
            'is_warm_up' => false,
            'status' => ReadingAttemptStatus::Evaluated,
        ]);

        $this->assertSame(100, app(SaveSkillProfileSnapshot::class)->current()->valueOf(SkillArea::Fundamentals));
    }

    public function test_a_reading_answer_still_being_evaluated_does_not_count(): void
    {
        $exercise = ReadingExamples::storedExercise();
        ReadingAttempt::query()->create([
            'reading_exercise_id' => $exercise->id,
            'answer' => 'It sums the prices.',
            'duration_seconds' => 30,
            'is_warm_up' => false,
            'status' => ReadingAttemptStatus::Evaluating,
        ]);

        $this->assertNull(app(SaveSkillProfileSnapshot::class)->current()->valueOf(SkillArea::Fundamentals));
    }
}
