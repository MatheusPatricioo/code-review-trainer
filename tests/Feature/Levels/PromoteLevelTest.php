<?php

declare(strict_types=1);

namespace Tests\Feature\Levels;

use App\Enums\Level;
use App\Enums\LevelChangeReason;
use App\Models\LevelChange;
use App\Models\TopicProgress;
use App\Models\TrainingSettings;
use App\Repositories\TrainingSettingsRepository;
use App\UseCases\Levels\PromoteLevel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use LogicException;
use Tests\TestCase;

class PromoteLevelTest extends TestCase
{
    use RefreshDatabase;

    private TrainingSettings $settings;

    protected function setUp(): void
    {
        parent::setUp();

        config(['training.difficulty.after_promotion' => 1]);
        $this->settings = (new TrainingSettingsRepository)->current();
        $this->settings->update(['levels' => ['main' => 'dev_1'], 'difficulty' => 5]);
    }

    public function test_the_promotion_moves_to_the_next_level_at_the_lightest_difficulty(): void
    {
        app(PromoteLevel::class)->execute();

        $settings = $this->settings->fresh();
        $this->assertSame([Level::Dev2, 1], [$settings->currentLevel(), $settings->difficulty]);
    }

    public function test_the_promotion_starts_the_new_level(): void
    {
        app(PromoteLevel::class)->execute();

        $this->assertNotNull($this->settings->fresh()->level_started_at);
    }

    public function test_the_promotion_is_recorded(): void
    {
        $change = app(PromoteLevel::class)->execute();

        $this->assertSame([Level::Dev1, Level::Dev2, LevelChangeReason::Promotion], [$change->from_level, $change->to_level, $change->reason]);
    }

    public function test_the_last_level_has_no_promotion(): void
    {
        $this->settings->update(['levels' => ['main' => 'dev_3']]);

        $this->expectException(LogicException::class);

        app(PromoteLevel::class)->execute();
    }

    public function test_the_promotion_page_shows_the_topics_mastered_in_the_level_left(): void
    {
        $this->topicProgress('dev_1', 'security', 'sql injection', mastered: true);
        $this->topicProgress('dev_1', 'database', 'indexes', mastered: false);
        $this->topicProgress('dev_2', 'ci_cd', 'rollback', mastered: true);

        app(PromoteLevel::class)->execute();

        $this->get(route('level-changes.show', LevelChange::query()->sole()))->assertInertia(fn (AssertableInertia $page) => $page
            ->component('Levels/LevelChange')
            ->where('kind', 'promotion')
            ->where('to', 'Dev 2')
            ->where('promotion.masteredTopics', ['security / sql injection'])
            ->etc());
    }

    private function topicProgress(string $level, string $domain, string $topic, bool $mastered): void
    {
        TopicProgress::query()->create([
            'track' => 'main', 'level' => $level, 'domain' => $domain, 'topic' => $topic,
            'correct_count' => 2, 'wrong_count' => 0, 'average_score' => 9.0, 'mastered' => $mastered,
        ]);
    }
}
