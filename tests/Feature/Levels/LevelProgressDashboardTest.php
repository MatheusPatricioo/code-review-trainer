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
        $this->get(route('dashboard'))->assertSee('Nível atual: dev_2')->assertSee('modo manual')->assertSee('dificuldade 3 de 5');
    }

    public function test_it_shows_a_bar_for_each_promotion_criterion(): void
    {
        LevelExamples::trainingReviews(Level::Dev2, [9, 8]);

        $this->get(route('dashboard'))
            ->assertSee('Média nos últimos PRs do nível: 8,5 (meta 8,0)')
            ->assertSee('Domínio mais fraco: 8,5 (meta 7,0)')
            ->assertSee('Taxa de falsos positivos: 0% (máximo 10%)');
    }

    public function test_the_promotion_criteria_ignore_the_reviews_of_lower_levels(): void
    {
        LevelExamples::trainingReviews(Level::Dev1, [2, 2]);
        LevelExamples::trainingReviews(Level::Dev2, [9, 9]);

        $this->get(route('dashboard'))->assertSee('Média nos últimos PRs do nível: 9,0');
    }

    public function test_it_offers_the_early_exam_before_it_unlocks(): void
    {
        $this->get(route('dashboard'))->assertSee('Fazer a prova antecipada');
    }

    public function test_it_offers_the_exam_once_it_unlocks(): void
    {
        LevelExamples::trainingReviews(Level::Dev2, [7, 7, 7]);

        $this->get(route('dashboard'))->assertSee('Fazer a prova')->assertDontSee('Fazer a prova antecipada');
    }

    public function test_it_lists_the_level_changes(): void
    {
        $change = (new LevelChangeRepository)->create(Track::Main, Level::Dev1, Level::Dev2, LevelChangeReason::Promotion, ['review_count' => 0]);

        $this->get(route('dashboard'))->assertSee('dev_1 → dev_2')->assertSee(route('level-changes.show', $change));
    }
}
