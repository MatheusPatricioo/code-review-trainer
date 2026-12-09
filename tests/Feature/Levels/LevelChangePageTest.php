<?php

declare(strict_types=1);

namespace Tests\Feature\Levels;

use App\Enums\DemotionReason;
use App\Enums\Level;
use App\Enums\LevelChangeReason;
use App\Enums\Track;
use App\Models\LevelChange;
use App\Repositories\LevelChangeRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class LevelChangePageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['training.promotion' => ['window' => 20, 'min_average' => 8.0, 'min_domain_average' => 7.0, 'max_false_positive_rate' => 0.10]]);
    }

    public function test_a_promotion_shows_the_domains_of_the_level_left(): void
    {
        $change = $this->change(LevelChangeReason::Promotion, [
            'review_count' => 12,
            'domains' => [['domain' => 'database', 'review_count' => 5, 'average_score' => 8.4]],
        ]);

        $this->get(route('level-changes.show', $change))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('from', 'Dev 1')
            ->where('promotion.reviewCount', 12)
            ->where('promotion.domains', [['domain' => 'database', 'reviewCount' => 5, 'averageScore' => '8,4']])
            ->etc());
    }

    public function test_a_demotion_lists_what_it_takes_to_go_back(): void
    {
        $change = $this->change(LevelChangeReason::Demotion, [], DemotionReason::LowAverage);

        $this->get(route('level-changes.show', $change))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('demotion.requirements', [
                'média ≥ 8,0 nos últimos 20 PRs do nível',
                'nenhum domínio abaixo de 7,0',
                'falsos positivos em até 10% dos comentários',
                'passar na prova de nível',
            ])
            ->etc());
    }

    public function test_a_placement_is_not_shown_as_a_demotion(): void
    {
        $change = $this->change(LevelChangeReason::Placement, ['placement_test_id' => 1, 'starting_difficulty' => 2]);

        $this->get(route('level-changes.show', $change))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('kind', 'placement')
            ->where('placement.startingDifficulty', 2)
            ->where('demotion', null)
            ->etc());
    }

    /**
     * @param  array<string, mixed>  $summary
     */
    private function change(LevelChangeReason $reason, array $summary, ?DemotionReason $demotionReason = null): LevelChange
    {
        return (new LevelChangeRepository)->create(Track::Main, Level::Dev1, Level::Dev2, $reason, $summary, $demotionReason);
    }
}
