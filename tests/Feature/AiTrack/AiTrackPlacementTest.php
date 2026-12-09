<?php

declare(strict_types=1);

namespace Tests\Feature\AiTrack;

use App\Contracts\LlmClient;
use App\Data\SkillProfile;
use App\Enums\Level;
use App\Enums\PlacementStatus;
use App\Enums\SkillArea;
use App\Enums\SnapshotOrigin;
use App\Enums\Track;
use App\Models\LevelChange;
use App\Models\PlacementTest;
use App\Models\SkillProfileSnapshot;
use App\Repositories\PlacementQuestionRepository;
use App\Repositories\SkillProfileSnapshotRepository;
use App\Repositories\TrainingSettingsRepository;
use App\UseCases\Placement\EvaluatePlacementAnswers;
use App\UseCases\Placement\GeneratePlacementQuestions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\Fakes\FakeLlmClient;
use Tests\Support\PlacementExamples;
use Tests\TestCase;

class AiTrackPlacementTest extends TestCase
{
    use RefreshDatabase;

    private FakeLlmClient $llmClient;

    private TrainingSettingsRepository $settings;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
        $this->llmClient = new FakeLlmClient;
        $this->app->instance(LlmClient::class, $this->llmClient);
        config([
            'domains.ai' => ['rag' => ['chunking'], 'tool_calling' => ['validating tool arguments']],
            'placement.rounds' => ['first_size' => 5, 'first_resume_questions' => 3, 'follow_up_size' => 2, 'follow_up_resume_questions' => 1],
            'placement.rules' => ['most_right_ratio' => 0.8, 'partly_right_ratio' => 0.5, 'difficulty_when_most_right' => 3],
            'tracks.ai.placement_technology_keywords' => ['openai', 'rag', 'prism'],
        ]);
        $this->settings = new TrainingSettingsRepository;
        $this->settings->switchTrack($this->settings->current(), Track::Ai);
    }

    public function test_a_placement_started_in_the_ai_track_belongs_to_the_ai_track(): void
    {
        $this->post(route('placement.manual'));

        $this->assertSame(Track::Ai, PlacementTest::query()->sole()->track);
    }

    public function test_with_ai_experience_the_first_round_is_ai_applied(): void
    {
        $this->confirmList([['name' => 'PHP', 'years' => 6], ['name' => 'OpenAI API', 'years' => 1]]);

        $this->assertSame(Level::AiApplied, PlacementTest::query()->sole()->current_level);
    }

    public function test_without_ai_experience_the_first_round_is_ai_fundamentals(): void
    {
        $this->confirmList([['name' => 'PHP', 'years' => 6]]);

        $this->assertSame(Level::AiFundamentals, PlacementTest::query()->sole()->current_level);
    }

    public function test_the_questions_get_only_the_ai_technologies_and_the_ai_domains(): void
    {
        $this->confirmList([['name' => 'Laravel', 'years' => 6], ['name' => 'OpenAI API', 'years' => 1]]);
        $this->llmClient->queueJsonResponse($this->questionsPayload(5, 3));

        app(GeneratePlacementQuestions::class)->execute(PlacementTest::query()->sole());

        $systemPrompt = $this->llmClient->receivedRequests()[0]->systemPrompt;
        $this->assertStringContainsString('"name": "OpenAI API"', $systemPrompt);
        $this->assertStringNotContainsString('"name": "Laravel"', $systemPrompt);
        $this->assertStringContainsString('rag, tool_calling', $systemPrompt);
    }

    public function test_without_ai_technologies_every_question_is_a_fundamental(): void
    {
        $this->confirmList([['name' => 'Laravel', 'years' => 6]]);
        $this->llmClient->queueJsonResponse($this->questionsPayload(5, 0));

        app(GeneratePlacementQuestions::class)->execute(PlacementTest::query()->sole());

        $this->assertSame(PlacementStatus::Answering, PlacementTest::query()->sole()->status);
    }

    public function test_the_result_moves_only_the_ai_track_level(): void
    {
        $this->completeWithFourOfFiveRight();

        $this->assertSame([Level::AiApplied, 3], [$this->settings->current()->currentLevel(), $this->settings->current()->difficulty]);
        $this->assertSame(Level::Dev1, $this->settings->current()->levelOf(Track::Main));
    }

    public function test_the_result_records_an_ai_track_placement_level_change(): void
    {
        $this->completeWithFourOfFiveRight();

        $this->assertSame([Track::Ai, Level::AiApplied], [LevelChange::query()->sole()->track, LevelChange::query()->sole()->to_level]);
    }

    public function test_finishing_while_the_main_track_is_active_still_sets_the_ai_level(): void
    {
        $test = $this->answeredFirstRound();
        $this->settings->switchTrack($this->settings->current(), Track::Main);

        $this->evaluate($test, [true, true, true, true, false]);

        $this->assertSame([Track::Main, Level::Dev1, Level::AiApplied], [$this->settings->current()->track, $this->settings->current()->currentLevel(), $this->settings->current()->levelOf(Track::Ai)]);
    }

    public function test_the_ai_placement_snapshot_keeps_the_main_track_placement_areas(): void
    {
        app(SkillProfileSnapshotRepository::class)->create(SnapshotOrigin::Placement, SkillProfile::fromArray([SkillArea::Database->value => 80]));

        $this->completeWithFourOfFiveRight();

        $snapshot = SkillProfileSnapshot::query()->latest('id')->first();
        $this->assertSame([80, 80], [$snapshot->profile()->valueOf(SkillArea::Database), $snapshot->profile()->valueOf(SkillArea::Ai)]);
    }

    public function test_skipping_in_the_ai_track_starts_at_the_chosen_ai_level(): void
    {
        $this->post(route('placement.skip'), ['level' => 'ai_applied']);

        $this->assertSame([Level::AiApplied, 1], [$this->settings->current()->currentLevel(), $this->settings->current()->difficulty]);
    }

    public function test_skipping_in_the_ai_track_refuses_a_main_track_level(): void
    {
        $this->post(route('placement.skip'), ['level' => 'dev_2'])->assertSessionHasErrors('level');
    }

    /**
     * @param  list<array{name: string, years: int}>  $technologies
     */
    private function confirmList(array $technologies): void
    {
        $this->post(route('placement.manual'));
        $this->put(route('placement.technologies', PlacementTest::query()->sole()), ['technologies' => $technologies, 'declared_level' => 'senior', 'roles' => 'back-end']);
    }

    private function answeredFirstRound(): PlacementTest
    {
        $this->confirmList([['name' => 'OpenAI API', 'years' => 1]]);
        $test = PlacementTest::query()->sole();
        $this->llmClient->queueJsonResponse($this->questionsPayload(5, 3));
        app(GeneratePlacementQuestions::class)->execute($test);
        $answers = [];

        foreach ((new PlacementQuestionRepository)->ofRound($test->fresh(), 1) as $question) {
            $answers[$question->id] = 'My answer';
        }

        $this->post(route('placement.answers', $test), ['answers' => $answers]);

        return $test->fresh();
    }

    private function completeWithFourOfFiveRight(): void
    {
        $this->evaluate($this->answeredFirstRound(), [true, true, true, true, false]);
    }

    /**
     * @param  list<bool>  $results
     */
    private function evaluate(PlacementTest $test, array $results): void
    {
        $this->llmClient->queueJsonResponse(PlacementExamples::evaluationPayload($results));

        app(EvaluatePlacementAnswers::class)->execute($test->fresh());
    }

    /**
     * @return array<string, mixed>
     */
    private function questionsPayload(int $count, int $resumeQuestions): array
    {
        $payload = PlacementExamples::questionsPayload($count, $resumeQuestions);
        $payload['questions'] = array_map(fn (array $question): array => [...$question, 'domain' => 'rag'], $payload['questions']);

        return $payload;
    }
}
