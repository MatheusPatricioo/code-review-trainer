<?php

declare(strict_types=1);

namespace Tests\Feature\Progress;

use App\Contracts\LlmClient;
use App\Data\PullRequestTopic;
use App\Enums\LlmTask;
use App\Enums\ReportPeriod;
use App\Enums\ReviewAction;
use App\Enums\ReviewStatus;
use App\Jobs\WriteReportTextJob;
use App\Models\ProgressReport;
use App\Models\Review;
use App\Repositories\ProgressReportRepository;
use App\Repositories\PullRequestRepository;
use App\UseCases\Progress\WriteReportText;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia;
use RuntimeException;
use Tests\Fakes\FakeLlmClient;
use Tests\Support\PullRequestExamples;
use Tests\TestCase;

class ProgressReportTest extends TestCase
{
    use RefreshDatabase;

    private FakeLlmClient $llmClient;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
        Carbon::setTestNow('2026-12-08 10:00:00');
        $this->llmClient = new FakeLlmClient;
        $this->app->instance(LlmClient::class, $this->llmClient);

        $this->evaluatedReview(score: 8.0, evaluatedAt: '2026-12-05 10:00:00');
        $this->evaluatedReview(score: 6.0, evaluatedAt: '2026-11-28 10:00:00');
        $this->evaluatedReview(score: 3.0, evaluatedAt: '2026-11-20 10:00:00');
    }

    public function test_the_command_generates_a_weekly_report_of_the_last_seven_days(): void
    {
        $this->artisan('reports:generate', ['--period' => 'weekly'])->assertSuccessful();

        $report = ProgressReport::query()->sole();
        $this->assertSame(
            [ReportPeriod::Weekly, '2026-12-01 10:00:00', ['count' => 1, 'previous_count' => 1]],
            [$report->period, $report->period_start->toDateTimeString(), $report->numbers['reviews']],
        );
    }

    public function test_the_monthly_report_covers_the_last_month(): void
    {
        $this->artisan('reports:generate', ['--period' => 'monthly'])->assertSuccessful();

        $this->assertSame(3, ProgressReport::query()->sole()->numbers['reviews']['count']);
    }

    public function test_the_command_refuses_an_unknown_period(): void
    {
        $this->artisan('reports:generate', ['--period' => 'daily'])->assertFailed();

        $this->assertSame(0, ProgressReport::query()->count());
    }

    public function test_generating_a_report_asks_the_queue_to_write_its_analysis(): void
    {
        $this->artisan('reports:generate', ['--period' => 'weekly']);

        Queue::assertPushed(WriteReportTextJob::class, fn (WriteReportTextJob $job): bool => $job->reportId === ProgressReport::query()->sole()->id);
    }

    public function test_the_llm_receives_only_the_calculated_numbers(): void
    {
        $report = $this->generatedReport();
        $this->llmClient->queueJsonResponse($this->analysisPayload());

        (new WriteReportTextJob($report->id))->handle(...$this->jobDependencies());

        $request = $this->llmClient->receivedRequests()[0];
        $this->assertSame(LlmTask::WriteReportText, $request->task);
        $this->assertEquals($report->numbers, json_decode($request->userPrompt, true));
    }

    public function test_the_analysis_is_saved_on_the_report(): void
    {
        $report = $this->generatedReport();
        $this->llmClient->queueJsonResponse($this->analysisPayload());

        (new WriteReportTextJob($report->id))->handle(...$this->jobDependencies());

        $this->assertSame('Você melhorou a nota.', $report->fresh()->analysis['overview']);
    }

    public function test_an_invalid_analysis_keeps_the_error_on_the_report(): void
    {
        $report = $this->generatedReport();
        $this->llmClient->queueJsonResponse(['overview' => 'Só isso.']);
        $this->llmClient->queueJsonResponse(['overview' => 'Só isso.']);

        (new WriteReportTextJob($report->id))->handle(...$this->jobDependencies());

        $this->assertNotNull($report->fresh()->analysis_error);
    }

    public function test_html_written_by_the_llm_is_escaped_on_the_report_page(): void
    {
        $report = $this->generatedReport();
        $report->update(['analysis' => [...$this->analysisPayload(), 'overview' => '<script>alert(1)</script>']]);

        $this->get(route('reports.show', $report))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('html', fn (string $html): bool => str_contains($html, '&lt;script&gt;') && ! str_contains($html, '<script>alert(1)</script>'))
            ->etc());
    }

    public function test_an_analysis_already_written_is_not_written_again(): void
    {
        $report = $this->generatedReport();
        $report->update(['analysis' => $this->analysisPayload()]);

        (new WriteReportTextJob($report->id))->handle(...$this->jobDependencies());

        $this->assertSame([], $this->llmClient->receivedRequests());
    }

    public function test_the_last_failed_try_keeps_the_error_on_the_report(): void
    {
        $report = $this->generatedReport();

        (new WriteReportTextJob($report->id))->failed(new RuntimeException('Ollama is not running.'));

        $this->assertSame('Ollama is not running.', $report->fresh()->analysis_error);
    }

    public function test_the_reports_page_lists_the_reports(): void
    {
        $this->generatedReport();

        $this->get(route('reports.index'))->assertInertia(fn (AssertableInertia $page) => $page
            ->component('Reports/Index')
            ->where('reports.0.period', 'Semanal')
            ->etc());
    }

    public function test_a_report_can_be_generated_on_demand(): void
    {
        $this->post(route('reports.store'), ['period' => 'monthly'])
            ->assertRedirect(route('reports.show', ProgressReport::query()->sole()));

        Queue::assertPushed(WriteReportTextJob::class);
    }

    public function test_the_report_page_shows_the_numbers_and_the_analysis(): void
    {
        $report = $this->generatedReport();
        $report->update(['analysis' => $this->analysisPayload()]);

        $this->get(route('reports.show', $report))->assertInertia(fn (AssertableInertia $page) => $page
            ->component('Reports/Show')
            ->where('html', fn (string $html): bool => str_contains($html, 'Você melhorou a nota.') && str_contains($html, 'Nota média'))
            ->where('state', 'ready')
            ->etc());
    }

    public function test_the_report_page_waits_while_the_text_is_written(): void
    {
        $report = $this->generatedReport();

        $this->get(route('reports.show', $report))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('state', 'writing')
            ->etc());
    }

    public function test_the_report_page_shows_why_the_text_was_not_written(): void
    {
        $report = $this->generatedReport();
        $report->update(['analysis_error' => 'Invalid JSON.']);

        $this->get(route('reports.show', $report))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('state', 'failed')
            ->where('error', 'Invalid JSON.')
            ->where('urls.writeAgain', route('reports.write-again', $report))
            ->etc());
    }

    public function test_a_failed_analysis_can_be_written_again(): void
    {
        $report = $this->generatedReport();
        $report->update(['analysis_error' => 'Invalid JSON.']);

        $this->post(route('reports.write-again', $report))->assertRedirect(route('reports.show', $report));

        $this->assertNull($report->fresh()->analysis_error);
        Queue::assertPushed(WriteReportTextJob::class);
    }

    public function test_the_report_exports_to_markdown(): void
    {
        $report = $this->generatedReport();

        $response = $this->get(route('reports.markdown', $report));

        $response->assertOk()->assertHeader('Content-Type', 'text/markdown; charset=UTF-8');
        $this->assertStringStartsWith('# Relatório semanal', $response->getContent());
    }

    public function test_the_report_exports_to_pdf(): void
    {
        $report = $this->generatedReport();
        $report->update(['analysis' => $this->analysisPayload()]);

        $response = $this->get(route('reports.pdf', $report));

        $response->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $response->getContent());
    }

    public function test_the_weekly_report_is_scheduled_on_mondays(): void
    {
        $this->assertSame('0 6 * * 1', $this->scheduledEvent('reports:generate --period=weekly')->expression);
    }

    public function test_the_monthly_report_is_scheduled_on_the_first_day_of_the_month(): void
    {
        $this->assertSame('0 6 1 * *', $this->scheduledEvent('reports:generate --period=monthly')->expression);
    }

    private function generatedReport(): ProgressReport
    {
        $this->artisan('reports:generate', ['--period' => 'weekly']);

        return ProgressReport::query()->latest('id')->first();
    }

    /**
     * @return array<string, string>
     */
    private function analysisPayload(): array
    {
        return [
            'overview' => 'Você melhorou a nota.',
            'better' => 'A nota média subiu.',
            'worse' => 'Nada piorou.',
            'focus' => 'Índices ainda precisam de atenção.',
            'next' => 'Treine índices.',
        ];
    }

    /**
     * @return list<object>
     */
    private function jobDependencies(): array
    {
        return [
            $this->app->make(WriteReportText::class),
            $this->app->make(ProgressReportRepository::class),
        ];
    }

    private function scheduledEvent(string $command): Event
    {
        $events = array_filter(
            $this->app->make(Schedule::class)->events(),
            fn (Event $event): bool => str_contains((string) $event->command, $command),
        );

        $this->assertCount(1, $events);

        return array_values($events)[0];
    }

    private function evaluatedReview(float $score, string $evaluatedAt): void
    {
        $repository = new PullRequestRepository;
        $pullRequest = $repository->create(PullRequestExamples::generated(topic: new PullRequestTopic('database', 'indexes')), diff: '');
        $repository->markReady($pullRequest, 'groq/groq-model');

        Review::query()->create([
            'pull_request_id' => $pullRequest->id,
            'action' => ReviewAction::RequestChanges,
            'consequence' => 'Changes requested.',
            'time_spent_seconds' => 600,
            'reference_time_seconds' => 500,
            'speed_ratio' => 1.2,
            'status' => ReviewStatus::Evaluated,
            'issues_total' => 1,
            'detection_rate' => 1.0,
            'false_positive_count' => 0,
            'verdict_correct' => true,
            'final_score' => $score,
            'passed' => $score >= 7.0,
            'evaluated_at' => $evaluatedAt,
        ]);
    }
}
