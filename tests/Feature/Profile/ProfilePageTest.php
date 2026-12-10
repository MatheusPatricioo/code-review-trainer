<?php

declare(strict_types=1);

namespace Tests\Feature\Profile;

use App\Data\SkillProfile;
use App\Enums\Confidence;
use App\Enums\Level;
use App\Enums\SkillArea;
use App\Enums\SnapshotOrigin;
use App\Enums\Theme;
use App\Enums\Track;
use App\Models\SkillProfileSnapshot;
use App\Models\TopicProgress;
use App\Repositories\TrainingSettingsRepository;
use App\Repositories\UserProfileRepository;
use App\UseCases\Profile\BuildProfilePage;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia;
use Tests\Support\LevelExamples;
use Tests\Support\TeachingExamples;
use Tests\TestCase;

class ProfilePageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
        (new UserProfileRepository)->current()->update(['display_name' => 'Matheus']);
    }

    public function test_the_page_shows_my_name(): void
    {
        $this->get(route('profile.show'))->assertInertia(fn (AssertableInertia $page) => $page
            ->component('Profile/Show')
            ->where('player.name', 'Matheus')
            ->etc());
    }

    public function test_the_page_is_dark_in_the_rpg_mode(): void
    {
        (new UserProfileRepository)->current()->update(['theme' => Theme::Rpg]);

        $this->get(route('profile.show'))->assertSee('data-theme="rpg"', escape: false);
    }

    public function test_the_dashboard_links_to_the_profile(): void
    {
        $this->get(route('dashboard'))->assertInertia(fn (AssertableInertia $page) => $page->where('urls.profile', route('profile.show'))->etc());
    }

    public function test_the_radar_gets_the_current_value_of_each_area(): void
    {
        LevelExamples::evaluate(LevelExamples::readyPullRequest(domain: 'security'), 8.0);

        $this->get(route('profile.show'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('radar', fn (Collection $areas): bool => $areas->pluck('current')->all() === [0, 0, 0, 0, 80, 0, 0, 0])
            ->etc());
    }

    public function test_the_highlights_show_the_strongest_and_weakest_areas(): void
    {
        LevelExamples::evaluate(LevelExamples::readyPullRequest(domain: 'security'), 9.0);
        LevelExamples::evaluate(LevelExamples::readyPullRequest(domain: 'database'), 5.0);

        $page = app(BuildProfilePage::class)->execute(null, null);

        $this->assertSame(['security', 'database'], [$page->current->strongest()?->value, $page->current->weakest()?->value]);
    }

    public function test_the_most_improved_area_compares_with_a_snapshot_a_month_old(): void
    {
        $this->snapshot(SnapshotOrigin::Regular, ['security' => 50], '-40 days');
        LevelExamples::evaluate(LevelExamples::readyPullRequest(domain: 'security'), 8.0);

        $this->assertSame(30, app(BuildProfilePage::class)->execute(null, null)->mostImproved['gain'] ?? null);
    }

    public function test_the_placement_layer_uses_the_placement_snapshot(): void
    {
        $this->snapshot(SnapshotOrigin::Placement, ['database' => 60], '-10 days');

        $page = app(BuildProfilePage::class)->execute(BuildProfilePage::LAYER_PLACEMENT, null);

        $this->assertSame(['Nivelamento', 60], [$page->overlayLabel, $page->overlay?->values['database']]);
    }

    public function test_the_month_ago_layer_uses_the_latest_snapshot_until_then(): void
    {
        $this->snapshot(SnapshotOrigin::Regular, ['database' => 40], '-50 days');
        $this->snapshot(SnapshotOrigin::Regular, ['database' => 55], '-35 days');
        $this->snapshot(SnapshotOrigin::Regular, ['database' => 90], '-5 days');

        $page = app(BuildProfilePage::class)->execute(BuildProfilePage::LAYER_MONTH_AGO, null);

        $this->assertSame(55, $page->overlay?->values['database']);
    }

    public function test_the_date_layer_uses_the_latest_snapshot_of_that_day(): void
    {
        $this->snapshot(SnapshotOrigin::Regular, ['database' => 40], '2026-11-01 09:00:00');
        $this->snapshot(SnapshotOrigin::Regular, ['database' => 45], '2026-11-01 18:00:00');
        $this->snapshot(SnapshotOrigin::Regular, ['database' => 90], '2026-11-02 09:00:00');

        $page = app(BuildProfilePage::class)->execute(BuildProfilePage::LAYER_DATE, CarbonImmutable::parse('2026-11-01'));

        $this->assertSame(45, $page->overlay?->values['database']);
    }

    public function test_a_layer_without_snapshot_shows_nothing_over_the_radar(): void
    {
        $this->get(route('profile.show', ['layer' => 'month']))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('layer', 'month')
            ->where('layerMissing', true)
            ->etc());
    }

    public function test_an_unknown_layer_is_refused(): void
    {
        $this->get(route('profile.show', ['layer' => 'yesterday']))->assertSessionHasErrors('layer');
    }

    public function test_an_area_shows_its_topics_and_my_mistakes(): void
    {
        LevelExamples::evaluate(LevelExamples::readyPullRequest(domain: 'database', topic: 'indexes'), 6.0);
        $review = TeachingExamples::failedReview();
        TeachingExamples::mistakeSummary(TeachingExamples::lesson($review), ['domain' => 'database', 'topic' => 'indexes', 'what_went_wrong' => ['Missed the missing index.']]);

        $details = app(BuildProfilePage::class)->execute(null, null)->areas[3];

        $this->assertSame(
            ['database', ['topic' => 'indexes', 'mistake' => 'Missed the missing index.']],
            [$details->area->value, $details->commonMistakes[0]],
        );
    }

    public function test_training_an_area_turns_on_the_focus_mode_with_its_domains(): void
    {
        $this->post(route('profile.areas.train', 'concurrency'))->assertRedirect(route('pull-requests.index'));

        $this->assertSame(['async_concurrency', 'performance'], (new TrainingSettingsRepository)->current()->focus_domains);
    }

    public function test_training_the_ai_area_switches_to_the_ai_track_with_its_domains_in_focus(): void
    {
        $this->post(route('profile.areas.train', 'ai'))->assertRedirect(route('pull-requests.index'));

        $settings = (new TrainingSettingsRepository)->current();
        $this->assertSame([Track::Ai, Track::Ai->domains()], [$settings->track, $settings->focus_domains]);
    }

    public function test_training_a_main_track_area_from_the_ai_track_switches_back_to_the_main_track(): void
    {
        $settings = new TrainingSettingsRepository;
        $settings->switchTrack($settings->current(), Track::Ai);

        $this->post(route('profile.areas.train', 'security'));

        $this->assertSame([Track::Main, ['security']], [$settings->current()->track, $settings->current()->focus_domains]);
    }

    public function test_the_ai_area_lists_the_topics_of_the_ai_track(): void
    {
        $details = collect(app(BuildProfilePage::class)->execute(null, null)->areas)->firstWhere('area', SkillArea::Ai);

        $this->assertContains('prompt caching', $details->untrainedTopics);
    }

    public function test_the_calibration_shows_how_often_i_was_right_for_each_confidence(): void
    {
        LevelExamples::evaluate(LevelExamples::readyPullRequest(), 8.0)->update(['confidence' => Confidence::Sure]);
        LevelExamples::evaluate(LevelExamples::readyPullRequest(), 4.0)->update(['confidence' => Confidence::Sure]);

        $this->get(route('profile.show'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('calibration.0', ['confidence' => 'Tenho certeza', 'reviewCount' => 2, 'correctRate' => 0.5])
            ->where('calibration.1', ['confidence' => 'Acho', 'reviewCount' => 0, 'correctRate' => null])
            ->etc());
    }

    public function test_the_calibration_leaves_out_reviews_sent_without_a_confidence(): void
    {
        LevelExamples::evaluate(LevelExamples::readyPullRequest(), 8.0);

        $this->get(route('profile.show'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('calibration.0.reviewCount', 0)
            ->etc());
    }

    public function test_the_counters_show_the_reviews_of_each_level(): void
    {
        LevelExamples::evaluate(LevelExamples::readyPullRequest(level: Level::Dev2), 8.0);
        LevelExamples::evaluate(LevelExamples::readyPullRequest(level: Level::Dev2), 4.0);

        $dev2 = app(BuildProfilePage::class)->execute(null, null)->activities[2];

        $this->assertSame([Level::Dev2, 2, 1, 0.5], [$dev2->level, $dev2->reviews, $dev2->passedReviews, $dev2->approvalRate()]);
    }

    public function test_the_counters_show_solved_exercises_of_the_lesson_level(): void
    {
        $lesson = TeachingExamples::lesson(TeachingExamples::failedReview());
        TeachingExamples::exercise($lesson, ['is_correct' => true]);
        TeachingExamples::exercise($lesson, ['position' => 2, 'is_correct' => false]);

        $this->assertSame(1, app(BuildProfilePage::class)->execute(null, null)->activities[1]->solvedExercises);
    }

    public function test_the_counters_show_mastered_topics_of_the_level(): void
    {
        TopicProgress::query()->create([
            'track' => 'main', 'level' => 'dev_1', 'domain' => 'database', 'topic' => 'indexes',
            'correct_count' => 3, 'wrong_count' => 0, 'average_score' => 9.0, 'review_step' => 0, 'mastered' => true,
        ]);

        $this->assertSame(1, app(BuildProfilePage::class)->execute(null, null)->activities[1]->masteredTopics);
    }

    public function test_the_counters_show_a_dash_without_reviews(): void
    {
        $this->get(route('profile.show'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('activities.0.approvalRate', '—')
            ->etc());
    }

    /**
     * @param  array<string, int>  $values
     */
    private function snapshot(SnapshotOrigin $origin, array $values, string $when): void
    {
        $snapshot = SkillProfileSnapshot::query()->create(['origin' => $origin, 'values' => SkillProfile::fromArray($values)->values]);
        $snapshot->forceFill(['created_at' => CarbonImmutable::parse($when)])->save();
    }
}
