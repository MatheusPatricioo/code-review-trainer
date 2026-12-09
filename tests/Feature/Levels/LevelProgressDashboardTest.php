<?php

declare(strict_types=1);

namespace Tests\Feature\Levels;

use App\Enums\Level;
use App\Enums\LevelChangeReason;
use App\Enums\Track;
use App\Models\TrainingSettings;
use App\Repositories\LevelChangeRepository;
use App\Repositories\TrainingSettingsRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia;
use Tests\Support\LevelExamples;
use Tests\TestCase;

class LevelProgressDashboardTest extends TestCase
{
    use RefreshDatabase;

    private TrainingSettings $settings;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
        config([
            'training.promotion' => ['window' => 2, 'min_average' => 8.0, 'min_domain_average' => 7.0, 'max_false_positive_rate' => 0.10],
            'training.exam_unlock' => ['min_reviews' => 3, 'early_reviews' => 99, 'early_min_average' => 9.0],
            'teaching.consolidated_after_failures' => 99,
        ]);
        $this->settings = (new TrainingSettingsRepository)->current();
        $this->settings->update(['mode' => 'manual', 'levels' => ['main' => 'dev_2'], 'difficulty' => 3]);
    }

    public function test_it_shows_the_level_the_mode_and_the_difficulty(): void
    {
        $this->get(route('dashboard'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('levelProgress.level', 'Dev 2')
            ->where('levelProgress.mode', 'manual')
            ->where('levelProgress.difficulty', 3)
            ->where('levelProgress.maxDifficulty', 5)
            ->etc());
    }

    public function test_it_shows_a_bar_for_each_promotion_criterion(): void
    {
        LevelExamples::trainingReviews(Level::Dev2, [9, 8]);

        $this->get(route('dashboard'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('levelProgress.promotion.criteria.0', ['label' => 'Média nos últimos PRs do nível', 'value' => '8,5', 'target' => 'meta 8,0', 'met' => true, 'progress' => 1])
            ->where('levelProgress.promotion.criteria.1', ['label' => 'Domínio mais fraco', 'value' => '8,5', 'target' => 'meta 7,0', 'met' => true, 'progress' => 1])
            ->where('levelProgress.promotion.criteria.2', ['label' => 'Taxa de falsos positivos', 'value' => '0%', 'target' => 'máximo 10%', 'met' => true, 'progress' => 1])
            ->etc());
    }

    public function test_the_promotion_criteria_ignore_the_reviews_of_lower_levels(): void
    {
        LevelExamples::trainingReviews(Level::Dev1, [2, 2]);
        LevelExamples::trainingReviews(Level::Dev2, [9, 9]);

        $this->get(route('dashboard'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('levelProgress.promotion.criteria.0.value', '9,0')
            ->etc());
    }

    public function test_it_offers_the_early_exam_before_it_unlocks(): void
    {
        $this->get(route('dashboard'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('levelProgress.exam.state', 'early')
            ->where('levelProgress.exam.startUrl', route('level-exams.store'))
            ->etc());
    }

    public function test_it_offers_the_exam_once_it_unlocks(): void
    {
        LevelExamples::trainingReviews(Level::Dev2, [7, 7, 7]);

        $this->get(route('dashboard'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('levelProgress.exam.state', 'unlocked')
            ->etc());
    }

    public function test_it_lists_the_level_changes(): void
    {
        $change = (new LevelChangeRepository)->create(Track::Main, Level::Dev1, Level::Dev2, LevelChangeReason::Promotion, ['review_count' => 0]);

        $this->get(route('dashboard'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('levelProgress.changes.0', [
                'date' => $change->created_at->format('d/m/Y'),
                'from' => 'Dev 1',
                'to' => 'Dev 2',
                'reason' => 'promoção',
                'url' => route('level-changes.show', $change),
            ])
            ->etc());
    }
}
