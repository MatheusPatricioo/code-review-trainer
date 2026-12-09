<?php

declare(strict_types=1);

namespace Tests\Feature\AiTrack;

use App\Enums\ExamPart;
use App\Enums\Level;
use App\Enums\Track;
use App\Jobs\GeneratePullRequestJob;
use App\Models\LevelExamAttempt;
use App\Repositories\TrainingSettingsRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\Support\TeachingExamples;
use Tests\TestCase;

class AiTrackLevelExamTest extends TestCase
{
    use RefreshDatabase;

    private TrainingSettingsRepository $settings;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
        config([
            'domains.main' => ['database' => ['indexes'], 'security' => ['idor']],
            'domains.ai' => ['rag' => ['chunking'], 'tool_calling' => ['validating tool arguments'], 'agents' => ['iteration limit']],
            'training.exam' => ['core_size' => 3, 'adaptive_size' => 1, 'core_difficulty' => 3, 'min_total' => 8.0, 'min_adaptive' => 7.0],
        ]);
        $this->settings = new TrainingSettingsRepository;
    }

    public function test_the_ai_track_exam_is_of_my_ai_level(): void
    {
        $this->switchTo(Track::Ai);

        $this->post(route('level-exams.store'));

        $attempt = LevelExamAttempt::query()->sole();
        $this->assertSame([Track::Ai, Level::AiFundamentals], [$attempt->track, $attempt->level]);
    }

    public function test_the_ai_track_exam_core_uses_the_ai_domains(): void
    {
        $this->switchTo(Track::Ai);

        $this->post(route('level-exams.store'));

        $core = LevelExamAttempt::query()->sole()->items()->where('part', ExamPart::Core->value)->orderBy('position')->pluck('domain')->all();
        $this->assertSame(['rag', 'tool_calling', 'agents'], $core);
    }

    public function test_the_ai_track_exam_asks_for_ai_track_pull_requests(): void
    {
        $this->switchTo(Track::Ai);

        $this->post(route('level-exams.store'));

        Queue::assertPushed(GeneratePullRequestJob::class, fn (GeneratePullRequestJob $job): bool => $job->target->track === Track::Ai && $job->target->level === Level::AiFundamentals);
    }

    public function test_a_main_track_exam_in_progress_is_not_opened_from_the_ai_track(): void
    {
        $this->post(route('level-exams.store'));
        $this->switchTo(Track::Ai);

        $this->post(route('level-exams.store'));

        $this->assertSame([Track::Main, Track::Ai], LevelExamAttempt::query()->orderBy('id')->pluck('track')->all());
    }

    public function test_the_ai_track_exam_leaves_out_the_open_mistakes_of_the_main_track(): void
    {
        $lesson = TeachingExamples::lesson(TeachingExamples::failedReview(), ['domain' => 'security', 'topic' => 'idor']);
        TeachingExamples::mistakeSummary($lesson);
        $this->switchTo(Track::Ai);

        $this->post(route('level-exams.store'));

        $this->assertNotContains('security', LevelExamAttempt::query()->sole()->items()->pluck('domain')->all());
    }

    private function switchTo(Track $track): void
    {
        $this->settings->switchTrack($this->settings->current(), $track);
    }
}
