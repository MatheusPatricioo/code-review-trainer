<?php

declare(strict_types=1);

namespace Tests\Feature\Placement;

use App\Contracts\LlmClient;
use App\Enums\DeclaredLevel;
use App\Enums\Level;
use App\Enums\LlmTask;
use App\Enums\PlacementStatus;
use App\Enums\Track;
use App\Exceptions\InvalidLlmResponseException;
use App\Exceptions\LlmRequestFailedException;
use App\Jobs\ExtractResumeTechnologiesJob;
use App\Models\LevelChange;
use App\Models\PlacementTest;
use App\Repositories\PlacementTestRepository;
use App\Repositories\TrainingSettingsRepository;
use App\Services\Llm\LlmModelResolver;
use App\UseCases\Placement\ExtractResumeTechnologies;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;
use Tests\Fakes\FakeLlmClient;
use Tests\Support\PlacementExamples;
use Tests\Support\ResumeFiles;
use Tests\TestCase;

class ResumePlacementTest extends TestCase
{
    use RefreshDatabase;

    private FakeLlmClient $llmClient;

    private PlacementTest $test;

    private string $resumePath;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
        Storage::fake('local');
        $this->llmClient = new FakeLlmClient;
        $this->app->instance(LlmClient::class, $this->llmClient);

        $this->test = (new PlacementTestRepository)->create(Track::Main, PlacementStatus::Extracting);
        $this->resumePath = 'placement/resumes/resume.docx';
        Storage::disk('local')->put($this->resumePath, (string) file_get_contents(ResumeFiles::docx([
            'Maria Souza - maria.souza@example.com - (11) 99999-0000',
            'Senior back-end developer at Acme since 2019',
            'PHP (6 years), Laravel (5 years), Redis',
        ])));
    }

    public function test_the_placement_page_offers_the_resume_the_manual_list_and_skipping(): void
    {
        $this->get(route('placement.index'))->assertInertia(fn (AssertableInertia $page) => $page
            ->component('Placement/Index')
            ->where('urls', ['resume' => route('placement.resume'), 'manual' => route('placement.manual'), 'skip' => route('placement.skip')])
            ->etc());
    }

    public function test_uploading_a_resume_starts_the_local_extraction_in_the_queue(): void
    {
        $this->post(route('placement.resume'), ['resume' => UploadedFile::fake()->create('cv.pdf', 20, 'application/pdf')]);

        Queue::assertPushed(ExtractResumeTechnologiesJob::class);
        $this->assertSame(PlacementStatus::Extracting, PlacementTest::query()->latest('id')->first()->status);
    }

    public function test_only_pdf_and_docx_are_accepted(): void
    {
        $this->post(route('placement.resume'), ['resume' => UploadedFile::fake()->create('cv.txt', 1, 'text/plain')])
            ->assertSessionHasErrors('resume');
    }

    public function test_the_extraction_uses_the_local_only_task(): void
    {
        $this->llmClient->queueJsonResponse(PlacementExamples::extractionPayload());

        $this->extract();

        $this->assertSame(LlmTask::ExtractResumeTechnologies, $this->llmClient->receivedRequests()[0]->task);
    }

    public function test_the_resume_only_goes_to_the_local_model_even_with_the_api_configured(): void
    {
        config(['llm.tasks.extract_resume_technologies' => ['provider' => 'gemini', 'model' => null]]);
        $this->app->forgetInstance(LlmModelResolver::class);

        $this->assertSame('ollama', app(LlmModelResolver::class)->resolve(LlmTask::ExtractResumeTechnologies)->provider);
    }

    public function test_the_local_model_reads_the_resume_text(): void
    {
        $this->llmClient->queueJsonResponse(PlacementExamples::extractionPayload());

        $this->extract();

        $this->assertStringContainsString('PHP (6 years), Laravel (5 years), Redis', $this->llmClient->receivedRequests()[0]->userPrompt);
    }

    public function test_the_extracted_list_is_saved_for_me_to_check(): void
    {
        $this->llmClient->queueJsonResponse(PlacementExamples::extractionPayload());

        $this->extract();

        $test = $this->test->fresh();
        $this->assertSame(
            [PlacementStatus::ReviewingTechnologies, 'Laravel', DeclaredLevel::Senior, ['back-end']],
            [$test->status, $test->technologies[1]['name'], $test->declared_level, $test->roles],
        );
    }

    public function test_the_resume_file_is_deleted_after_the_extraction(): void
    {
        $this->llmClient->queueJsonResponse(PlacementExamples::extractionPayload());

        $this->extract();

        Storage::disk('local')->assertMissing($this->resumePath);
    }

    public function test_the_resume_file_is_deleted_when_the_extraction_fails(): void
    {
        $this->llmClient->queueFailure(new LlmRequestFailedException('Ollama is not running.'));

        try {
            $this->extract();
        } catch (LlmRequestFailedException) {
            // The job reports the failure; here only the file matters.
        }

        Storage::disk('local')->assertMissing($this->resumePath);
    }

    public function test_an_answer_with_a_field_other_than_the_technical_ones_is_refused(): void
    {
        $withPersonalData = [...PlacementExamples::extractionPayload(), 'name' => 'Maria Souza'];
        $this->llmClient->queueJsonResponse($withPersonalData)->queueJsonResponse($withPersonalData);

        $this->expectException(InvalidLlmResponseException::class);

        $this->extract();
    }

    public function test_a_technology_with_a_field_other_than_name_and_years_is_refused(): void
    {
        $payload = PlacementExamples::extractionPayload();
        $payload['technologies'][0]['company'] = 'Acme';
        $this->llmClient->queueJsonResponse($payload)->queueJsonResponse($payload);

        $this->expectException(InvalidLlmResponseException::class);

        $this->extract();
    }

    public function test_the_resume_file_is_deleted_when_the_answer_is_refused(): void
    {
        $withPersonalData = [...PlacementExamples::extractionPayload(), 'email' => 'maria.souza@example.com'];
        $this->llmClient->queueJsonResponse($withPersonalData)->queueJsonResponse($withPersonalData);

        try {
            $this->extract();
        } catch (InvalidLlmResponseException) {
            // Refused, as expected.
        }

        Storage::disk('local')->assertMissing($this->resumePath);
    }

    public function test_a_failed_extraction_keeps_the_error_and_deletes_the_file(): void
    {
        (new ExtractResumeTechnologiesJob($this->test->id, $this->resumePath))->failed(new LlmRequestFailedException('Ollama is not running.'));

        Storage::disk('local')->assertMissing($this->resumePath);
        $this->assertSame([PlacementStatus::ExtractionFailed, 'Ollama is not running.'], [$this->test->fresh()->status, $this->test->fresh()->error]);
    }

    public function test_the_failed_extraction_page_offers_the_manual_list(): void
    {
        $this->test->update(['status' => PlacementStatus::ExtractionFailed, 'error' => 'Ollama is not running.']);

        $this->get(route('placement.show', $this->test))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('error', 'Ollama is not running.')
            ->where('urls.manual', route('placement.manual'))
            ->etc());
    }

    public function test_the_extraction_page_waits_and_refreshes(): void
    {
        $this->get(route('placement.show', $this->test))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('status', 'extracting')
            ->where('waiting', true)
            ->etc());
    }

    public function test_the_list_page_shows_the_extracted_technologies_to_edit(): void
    {
        $this->test->update(['status' => PlacementStatus::ReviewingTechnologies, 'technologies' => [['name' => 'Laravel', 'years' => 5]]]);

        $this->get(route('placement.show', $this->test))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('technologies.rows.0.name', 'Laravel')
            ->etc());
    }

    public function test_starting_by_hand_opens_an_empty_list(): void
    {
        $this->post(route('placement.manual'));

        $test = PlacementTest::query()->latest('id')->first();
        $this->assertSame([PlacementStatus::ReviewingTechnologies, []], [$test->status, $test->technologies]);
    }

    public function test_skipping_starts_at_the_chosen_level_with_the_lightest_difficulty(): void
    {
        $this->post(route('placement.skip'), ['level' => 'dev_2'])->assertRedirect(route('home'));

        $settings = (new TrainingSettingsRepository)->current();
        $this->assertSame([Level::Dev2, 1], [$settings->currentLevel(), $settings->difficulty]);
    }

    public function test_skipping_records_a_placement_level_change(): void
    {
        $this->post(route('placement.skip'), ['level' => 'reading']);

        $this->assertSame(Level::Reading, LevelChange::query()->sole()->to_level);
    }

    public function test_deleting_the_technical_list_keeps_the_result(): void
    {
        $test = PlacementExamples::reviewedTest(['status' => PlacementStatus::Completed, 'starting_level' => 'dev_2']);

        $this->delete(route('placement.technical-lists.destroy'))->assertRedirect(route('settings.edit'));

        $test->refresh();
        $this->assertSame([null, null, Level::Dev2], [$test->technologies, $test->declared_level, $test->starting_level]);
    }

    private function extract(): void
    {
        app(ExtractResumeTechnologies::class)->execute($this->test, $this->resumePath);
    }
}
