<?php

declare(strict_types=1);

namespace Tests\Feature\Levels;

use App\Enums\Level;
use App\Events\ReviewEvaluated;
use App\Models\TrainingSettings;
use App\Repositories\TrainingSettingsRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\Support\TeachingExamples;
use Tests\TestCase;

class AdaptiveDifficultyTest extends TestCase
{
    use RefreshDatabase;

    private TrainingSettings $settings;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
        config(['training.difficulty.raise_after_passes' => 3, 'training.difficulty.lower_after_failures' => 2]);
        $this->settings = (new TrainingSettingsRepository)->current();
        $this->settings->update(['mode' => 'recommended', 'levels' => ['main' => 'dev_1'], 'difficulty' => 2]);
    }

    public function test_passes_in_a_row_raise_the_difficulty_in_the_recommended_mode(): void
    {
        $this->passedReviews(3);

        $this->assertSame(3, $this->settings->fresh()->difficulty);
    }

    public function test_failures_in_a_row_lower_the_difficulty_in_the_recommended_mode(): void
    {
        ReviewEvaluated::dispatch(TeachingExamples::failedReview());
        ReviewEvaluated::dispatch(TeachingExamples::failedReview());

        $this->assertSame(1, $this->settings->fresh()->difficulty);
    }

    public function test_the_difficulty_does_not_change_in_the_manual_mode(): void
    {
        $this->settings->update(['mode' => 'manual']);

        $this->passedReviews(3);

        $this->assertSame(2, $this->settings->fresh()->difficulty);
    }

    public function test_a_review_of_another_level_does_not_change_the_difficulty(): void
    {
        $this->settings->update(['levels' => ['main' => 'dev_2']]);

        $this->passedReviews(3);

        $this->assertSame(2, $this->settings->fresh()->difficulty);
    }

    public function test_changing_the_settings_starts_the_streak_again(): void
    {
        $this->passedReviews(2);

        $this->put(route('settings.update'), ['mode' => 'recommended', 'level' => Level::Dev1->value, 'difficulty' => 2]);
        $this->passedReviews(1);

        $this->assertSame(2, $this->settings->fresh()->difficulty);
    }

    private function passedReviews(int $count): void
    {
        foreach (range(1, $count) as $ignored) {
            ReviewEvaluated::dispatch(TeachingExamples::passedReview());
        }
    }
}
