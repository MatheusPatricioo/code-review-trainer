<?php

declare(strict_types=1);

namespace Tests\Feature\Placement;

use App\Contracts\LlmClient;
use App\Enums\Level;
use App\Enums\LevelChangeReason;
use App\Enums\LlmTask;
use App\Enums\PlacementStatus;
use App\Enums\SkillArea;
use App\Enums\SnapshotOrigin;
use App\Exceptions\InvalidGeneratedContentException;
use App\Jobs\EvaluatePlacementAnswersJob;
use App\Jobs\GeneratePlacementQuestionsJob;
use App\Models\LevelChange;
use App\Models\PlacementQuestion;
use App\Models\PlacementTest;
use App\Models\SkillProfileSnapshot;
use App\Repositories\PlacementQuestionRepository;
use App\Repositories\PlacementTestRepository;
use App\Repositories\TrainingSettingsRepository;
use App\UseCases\Placement\EvaluatePlacementAnswers;
use App\UseCases\Placement\ExtractResumeTechnologies;
use App\UseCases\Placement\GeneratePlacementQuestions;
use App\UseCases\Profile\FindTrackPosition;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;
use Tests\Fakes\FakeLlmClient;
use Tests\Support\PlacementExamples;
use Tests\Support\ResumeFiles;
use Tests\TestCase;

class PlacementQuestionsTest extends TestCase
{
    use RefreshDatabase;

    private FakeLlmClient $llmClient;

    private PlacementTest $test;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
        Storage::fake('local');
        $this->llmClient = new FakeLlmClient;
        $this->app->instance(LlmClient::class, $this->llmClient);
        config([
            'placement.rounds' => ['first_size' => 5, 'first_resume_questions' => 3, 'follow_up_size' => 2, 'follow_up_resume_questions' => 1],
            'placement.rules' => ['most_right_ratio' => 0.8, 'partly_right_ratio' => 0.5, 'difficulty_when_most_right' => 3],
        ]);
        (new TrainingSettingsRepository)->current();
        $this->test = PlacementExamples::reviewedTest();
    }

    public function test_confirming_the_list_starts_the_first_round_at_the_level_of_the_declared_seniority(): void
    {
        $this->confirmList(declaredLevel: 'mid');

        $test = $this->test->fresh();
        $this->assertSame([PlacementStatus::GeneratingQuestions, 1, Level::Dev2, 5], [$test->status, $test->current_round, $test->current_level, $test->current_round_size]);
        Queue::assertPushed(GeneratePlacementQuestionsJob::class);
    }

    public function test_without_a_declared_level_the_first_round_is_dev_1(): void
    {
        $this->confirmList(declaredLevel: '');

        $this->assertSame(Level::Dev1, $this->test->fresh()->current_level);
    }

    public function test_confirming_keeps_my_edits_to_the_list(): void
    {
        $this->confirmList(declaredLevel: 'senior');

        $this->assertEquals([['name' => 'Go', 'years' => 2]], $this->test->fresh()->technologies);
    }

    public function test_the_empty_rows_of_the_form_do_not_count_toward_the_technology_limit(): void
    {
        config(['placement.max_technologies' => 3]);

        $this->put(route('placement.technologies', $this->test), [
            'technologies' => [...$this->technologyRows(3), ...array_fill(0, 5, ['name' => '', 'years' => null])],
        ])->assertSessionHasNoErrors();
    }

    public function test_more_filled_technologies_than_the_limit_are_refused(): void
    {
        config(['placement.max_technologies' => 3]);

        $this->put(route('placement.technologies', $this->test), ['technologies' => $this->technologyRows(4)])
            ->assertSessionHasErrors('technologies');
    }

    public function test_the_questions_mix_the_declared_technologies_and_the_fundamentals(): void
    {
        $this->generateFirstRound();

        $origins = PlacementQuestion::query()->orderBy('position')->pluck('origin')->map->value->all();
        $this->assertSame(['resume', 'resume', 'resume', 'fundamentals', 'fundamentals'], $origins);
    }

    public function test_the_generation_uses_the_placement_task_with_the_technical_list(): void
    {
        $this->generateFirstRound();

        $request = $this->llmClient->receivedRequests()[0];
        $this->assertSame(LlmTask::GeneratePlacementQuestions, $request->task);
        $this->assertStringContainsString('"name": "Laravel"', $request->systemPrompt);
    }

    public function test_the_api_receives_only_the_technical_list_and_never_the_resume(): void
    {
        Storage::disk('local')->put('placement/resumes/cv.docx', (string) file_get_contents(ResumeFiles::docx([
            'Maria Souza - maria.souza@example.com - Rua das Flores, 10',
            'Senior developer at Acme Corp since 2019: PHP and Laravel',
        ])));
        $test = PlacementTest::query()->create(['track' => 'main', 'status' => PlacementStatus::Extracting]);
        $this->llmClient->queueJsonResponse(PlacementExamples::extractionPayload());
        app(ExtractResumeTechnologies::class)->execute($test, 'placement/resumes/cv.docx');
        $this->put(route('placement.technologies', $test), [
            'technologies' => [['name' => 'PHP', 'years' => 6], ['name' => 'Laravel', 'years' => 5]],
            'declared_level' => 'senior',
            'roles' => 'back-end',
        ]);
        $this->llmClient->queueJsonResponse(PlacementExamples::questionsPayload(5, 3));

        app(GeneratePlacementQuestions::class)->execute($test->fresh());

        $request = $this->llmClient->receivedRequests()[1];
        $sentToApi = $request->systemPrompt."\n".$request->userPrompt;
        $expectedList = json_encode(['technologies' => [['name' => 'PHP', 'years' => 6.0], ['name' => 'Laravel', 'years' => 5.0]], 'declared_level' => 'senior', 'roles' => ['back-end']], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        $this->assertStringContainsString((string) $expectedList, $sentToApi);
        foreach (['Maria', 'maria.souza', 'Flores', 'Acme', '2019'] as $personalData) {
            $this->assertStringNotContainsString($personalData, $sentToApi);
        }
    }

    public function test_without_technologies_every_question_is_a_fundamental(): void
    {
        $this->test->update(['technologies' => [], 'current_level' => Level::Dev1, 'current_round_size' => 5, 'status' => PlacementStatus::GeneratingQuestions]);
        $this->llmClient->queueJsonResponse(PlacementExamples::questionsPayload(5, 0));

        app(GeneratePlacementQuestions::class)->execute($this->test->fresh());

        $this->assertSame(5, PlacementQuestion::query()->where('origin', 'fundamentals')->count());
    }

    public function test_a_wrong_number_of_resume_questions_fails_the_round_clearly(): void
    {
        $this->startRound(Level::Dev3, 5);
        $this->llmClient->queueJsonResponse(PlacementExamples::questionsPayload(5, 1));

        $this->expectException(InvalidGeneratedContentException::class);

        app(GeneratePlacementQuestions::class)->execute($this->test->fresh());
    }

    public function test_a_failed_generation_offers_to_try_again(): void
    {
        $this->startRound(Level::Dev3, 5);
        $this->llmClient->queueJsonResponse(PlacementExamples::questionsPayload(5, 1));

        (new GeneratePlacementQuestionsJob($this->test->id))->handle(app(GeneratePlacementQuestions::class), app(PlacementTestRepository::class));

        $this->assertSame(PlacementStatus::Failed, $this->test->fresh()->status);
        $this->get(route('placement.show', $this->test))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('status', 'failed')
            ->where('urls.retry', route('placement.retry', $this->test))
            ->etc());
    }

    public function test_trying_again_generates_the_round_again(): void
    {
        $this->startRound(Level::Dev3, 5);
        $this->test->update(['status' => PlacementStatus::Failed]);

        $this->post(route('placement.retry', $this->test));

        $this->assertSame(PlacementStatus::GeneratingQuestions, $this->test->fresh()->status);
        Queue::assertPushed(GeneratePlacementQuestionsJob::class);
    }

    public function test_the_questions_page_never_shows_the_answer_key(): void
    {
        $this->generateFirstRound();

        $this->get(route('placement.show', $this->test))
            ->assertDontSee('Answer key 1')
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Placement/Show')
                ->where('questions.0.statement', 'Question 1: why does the index matter here?')
                ->missing('questions.0.answerKey')
                ->etc());
    }

    public function test_sending_the_answers_saves_them_and_starts_the_evaluation(): void
    {
        $this->generateFirstRound();

        $this->answerRound();

        $this->assertSame([PlacementStatus::Evaluating, 'My answer'], [$this->test->fresh()->status, PlacementQuestion::query()->first()->answer]);
        Queue::assertPushed(EvaluatePlacementAnswersJob::class);
    }

    public function test_the_evaluation_judges_each_answer_with_the_answer_key(): void
    {
        $this->generateFirstRound();
        $this->answerRound();

        $this->evaluate([true, true, true, true, false]);

        $request = $this->llmClient->receivedRequests()[1];
        $this->assertSame(LlmTask::EvaluatePlacementAnswers, $request->task);
        $this->assertStringContainsString('Answer key 1: the query scans the whole table.', $request->userPrompt);
        $this->assertSame(4, PlacementQuestion::query()->where('is_correct', true)->count());
    }

    public function test_most_right_starts_at_the_level_of_the_resume(): void
    {
        $this->generateFirstRound();
        $this->answerRound();

        $this->evaluate([true, true, true, true, false]);

        $settings = (new TrainingSettingsRepository)->current();
        $this->assertSame([PlacementStatus::Completed, Level::Dev3, 3], [$this->test->fresh()->status, $settings->currentLevel(), $settings->difficulty]);
    }

    public function test_partly_right_starts_at_the_lightest_difficulty(): void
    {
        $this->generateFirstRound();
        $this->answerRound();

        $this->evaluate([true, true, true, false, false]);

        $settings = (new TrainingSettingsRepository)->current();
        $this->assertSame([Level::Dev3, 1], [$settings->currentLevel(), $settings->difficulty]);
    }

    public function test_most_wrong_asks_a_short_round_of_the_level_below(): void
    {
        $this->generateFirstRound();
        $this->answerRound();

        $this->evaluate([true, false, false, false, false]);

        $test = $this->test->fresh();
        $this->assertSame([PlacementStatus::GeneratingQuestions, 2, Level::Dev2, 2], [$test->status, $test->current_round, $test->current_level, $test->current_round_size]);
        Queue::assertPushed(GeneratePlacementQuestionsJob::class);
    }

    public function test_the_follow_up_round_has_one_question_about_the_resume(): void
    {
        $this->startRound(Level::Dev2, 2, round: 2);
        $this->llmClient->queueJsonResponse(PlacementExamples::questionsPayload(2, 1));

        app(GeneratePlacementQuestions::class)->execute($this->test->fresh());

        $this->assertSame(1, PlacementQuestion::query()->where('origin', 'resume')->count());
    }

    public function test_failing_dev_1_asks_code_reading_questions(): void
    {
        $this->startRound(Level::Dev1, 2, round: 2);
        $this->llmClient->queueJsonResponse(PlacementExamples::questionsPayload(2, 1));
        app(GeneratePlacementQuestions::class)->execute($this->test->fresh());
        $this->answerRound();

        $this->evaluate([false, false]);

        $this->assertSame(Level::Reading, $this->test->fresh()->current_level);
    }

    public function test_the_code_reading_round_only_has_code_reading_fundamentals(): void
    {
        $this->startRound(Level::Reading, 2, round: 3);
        $this->llmClient->queueJsonResponse(PlacementExamples::questionsPayload(2, 0, format: 'code_reading'));

        app(GeneratePlacementQuestions::class)->execute($this->test->fresh());

        $this->assertSame(2, PlacementQuestion::query()->where('format', 'code_reading')->where('origin', 'fundamentals')->count());
    }

    public function test_failing_the_code_reading_starts_at_the_reading_level(): void
    {
        $this->startRound(Level::Reading, 2, round: 3);
        $this->llmClient->queueJsonResponse(PlacementExamples::questionsPayload(2, 0, format: 'code_reading'));
        app(GeneratePlacementQuestions::class)->execute($this->test->fresh());
        $this->answerRound();

        $this->evaluate([true, false]);

        $this->assertSame([Level::Reading, Level::Reading], [$this->test->fresh()->starting_level, app(FindTrackPosition::class)->execute()->level]);
    }

    public function test_an_empty_answer_is_never_right(): void
    {
        $this->generateFirstRound();
        $this->answerRound();
        PlacementQuestion::query()->where('position', 1)->update(['answer' => '']);

        $this->evaluate([true, true, true, true, true]);

        $this->assertFalse(PlacementQuestion::query()->where('position', 1)->sole()->is_correct);
    }

    public function test_the_result_records_a_placement_level_change(): void
    {
        $this->completeWithFourRight();

        $change = LevelChange::query()->sole();
        $this->assertSame([LevelChangeReason::Placement, Level::Dev3], [$change->reason, $change->to_level]);
    }

    public function test_the_result_saves_a_placement_snapshot_from_the_answers(): void
    {
        $this->completeWithFourRight();

        // Positions 1, 3 and 5 are database (5 is wrong); 2 and 4 are security.
        $snapshot = SkillProfileSnapshot::query()->sole();
        $this->assertSame([SnapshotOrigin::Placement, 67, 100], [
            $snapshot->origin, $snapshot->profile()->valueOf(SkillArea::Database), $snapshot->profile()->valueOf(SkillArea::Security),
        ]);
    }

    public function test_the_result_page_shows_the_starting_point_strengths_weaknesses_and_reason(): void
    {
        $this->completeWithFourRight();

        $this->get(route('placement.show', $this->test))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('result.startingLevel', 'Dev 3')
            ->where('result.difficulty', 3)
            ->where('result.strengths', fn (Collection $strengths): bool => $strengths->contains('Banco de dados'))
            ->where('result.reason', fn (string $reason): bool => str_contains($reason, 'Rodada 1 (dev_3): 4 de 5 certas.'))
            ->etc());
    }

    public function test_the_result_page_shows_the_answer_keys_after_the_end(): void
    {
        $this->completeWithFourRight();

        $this->get(route('placement.show', $this->test))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('evaluated', fn (Collection $questions): bool => $questions->pluck('answerKey')->contains('Answer key 1: the query scans the whole table.'))
            ->etc());
    }

    /**
     * @return list<array{name: string, years: int}>
     */
    private function technologyRows(int $count): array
    {
        return array_map(fn (int $number): array => ['name' => "Tech {$number}", 'years' => 1], range(1, $count));
    }

    private function confirmList(string $declaredLevel): void
    {
        $this->put(route('placement.technologies', $this->test), [
            'technologies' => [['name' => 'Go', 'years' => 2], ['name' => '', 'years' => null]],
            'declared_level' => $declaredLevel,
            'roles' => 'back-end, infra',
        ])->assertRedirect(route('placement.show', $this->test));
    }

    private function startRound(Level $level, int $size, int $round = 1): void
    {
        $this->test->update(['current_round' => $round, 'current_level' => $level, 'current_round_size' => $size, 'status' => PlacementStatus::GeneratingQuestions]);
    }

    private function generateFirstRound(): void
    {
        $this->startRound(Level::Dev3, 5);
        $this->llmClient->queueJsonResponse(PlacementExamples::questionsPayload(5, 3));

        app(GeneratePlacementQuestions::class)->execute($this->test->fresh());
    }

    private function answerRound(): void
    {
        $test = $this->test->fresh();
        $answers = [];

        foreach ((new PlacementQuestionRepository)->ofRound($test, $test->current_round) as $question) {
            $answers[$question->id] = 'My answer';
        }

        $this->post(route('placement.answers', $test), ['answers' => $answers])->assertRedirect(route('placement.show', $test));
    }

    /**
     * @param  list<bool>  $results
     */
    private function evaluate(array $results): void
    {
        $this->llmClient->queueJsonResponse(PlacementExamples::evaluationPayload($results));

        app(EvaluatePlacementAnswers::class)->execute($this->test->fresh());
    }

    private function completeWithFourRight(): void
    {
        $this->generateFirstRound();
        $this->answerRound();
        $this->evaluate([true, true, true, true, false]);
    }
}
