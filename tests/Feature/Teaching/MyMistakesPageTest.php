<?php

declare(strict_types=1);

namespace Tests\Feature\Teaching;

use App\Models\Lesson;
use App\Models\MistakeSummary;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Inertia\Testing\AssertableInertia;
use Tests\Support\TeachingExamples;
use Tests\TestCase;

class MyMistakesPageTest extends TestCase
{
    use RefreshDatabase;

    private Lesson $idempotencyLesson;

    private Lesson $databaseLesson;

    protected function setUp(): void
    {
        parent::setUp();

        $this->idempotencyLesson = TeachingExamples::lesson(TeachingExamples::failedReview());
        TeachingExamples::mistakeSummary($this->idempotencyLesson, ['what_went_wrong' => ['IDEMPOTENCY_MISTAKE'], 'overcome' => true]);

        $this->databaseLesson = TeachingExamples::lesson(TeachingExamples::failedReview(), ['domain' => 'database', 'topic' => 'n+1 queries']);
        TeachingExamples::mistakeSummary($this->databaseLesson, ['what_went_wrong' => ['N_PLUS_ONE_MISTAKE']]);
    }

    public function test_it_lists_every_mistake_summary_with_its_parts(): void
    {
        $this->get(route('mistakes.index'))->assertInertia(fn (AssertableInertia $page) => $page
            ->component('Teaching/Mistakes')
            ->has('summaries', 2)
            ->has('summaries.0.whyItMatters')
            ->has('summaries.0.whatToKnow')
            ->has('summaries.0.howToRecognize')
            ->etc());
    }

    public function test_the_newest_summary_comes_first(): void
    {
        $this->get(route('mistakes.index'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('summaries', fn (Collection $summaries): bool => $summaries->pluck('whatWentWrong.0')->all() === ['N_PLUS_ONE_MISTAKE', 'IDEMPOTENCY_MISTAKE'])
            ->etc());
    }

    public function test_it_shows_which_summaries_were_overcome(): void
    {
        $this->get(route('mistakes.index'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('summaries.0.overcome', false)
            ->where('summaries.1.overcome', true)
            ->etc());
    }

    public function test_it_filters_by_domain(): void
    {
        $this->get(route('mistakes.index', ['domain' => 'database']))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('summaries', fn (Collection $summaries): bool => $summaries->pluck('whatWentWrong.0')->all() === ['N_PLUS_ONE_MISTAKE'])
            ->where('filter.domain', 'database')
            ->etc());
    }

    public function test_it_filters_by_topic(): void
    {
        $this->get(route('mistakes.index', ['topic' => 'job idempotency']))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('summaries', fn (Collection $summaries): bool => $summaries->pluck('whatWentWrong.0')->all() === ['IDEMPOTENCY_MISTAKE'])
            ->etc());
    }

    public function test_it_filters_by_whether_it_was_overcome(): void
    {
        $this->get(route('mistakes.index', ['overcome' => 'no']))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('summaries', fn (Collection $summaries): bool => $summaries->pluck('whatWentWrong.0')->all() === ['N_PLUS_ONE_MISTAKE'])
            ->where('filter.overcome', 'no')
            ->etc());
    }

    public function test_the_filters_offer_the_domains_and_topics_i_have(): void
    {
        $this->get(route('mistakes.index'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('options.domains', fn (Collection $domains): bool => $domains->contains('database'))
            ->where('options.topics', fn (Collection $topics): bool => $topics->contains('n+1 queries'))
            ->etc());
    }

    public function test_a_consolidated_summary_shows_the_exercise_plan(): void
    {
        MistakeSummary::query()->create([
            'what_went_wrong' => ['REPEATED_PATTERN'], 'why_it_matters' => 'y', 'what_to_know' => ['z'], 'how_to_recognize' => ['w'],
            'exercise_plan' => ['PLAN_STEP'], 'consolidated' => true, 'generated_by' => 'ollama/qwen',
        ]);

        $this->get(route('mistakes.index'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('summaries.0.consolidated', true)
            ->where('summaries.0.whatWentWrong', ['REPEATED_PATTERN'])
            ->where('summaries.0.exercisePlan', ['PLAN_STEP'])
            ->etc());
    }

    public function test_a_summary_links_to_its_lesson(): void
    {
        $this->get(route('mistakes.index'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('summaries', fn (Collection $summaries): bool => $summaries->contains('lessonUrl', route('lessons.show', $this->idempotencyLesson)))
            ->etc());
    }

    public function test_the_menu_leads_to_my_mistakes(): void
    {
        $this->get(route('home'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('navigation.main.3', ['label' => 'Meus erros', 'url' => route('mistakes.index')])
            ->etc());
    }
}
