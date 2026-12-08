<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Llm;

use App\Enums\LlmTask;
use App\Exceptions\LlmConfigurationException;
use App\Exceptions\SameModelValidationException;
use App\Services\Llm\LlmModelResolver;
use PHPUnit\Framework\TestCase;

class LlmModelResolverTest extends TestCase
{
    private const array PROVIDERS = [
        'gemini' => ['model' => 'gemini-model'],
        'groq' => ['model' => 'groq-model'],
        'openrouter' => ['model' => 'openrouter-model'],
        'ollama' => ['model' => 'local-model'],
    ];

    private LlmModelResolver $resolver;

    protected function setUp(): void
    {
        parent::setUp();

        $this->resolver = $this->resolverWithTasks([
            'generate_pull_request' => ['provider' => 'gemini'],
            'review_pull_request_blind' => ['provider' => 'groq'],
            'judge_review_explanations' => ['provider' => 'groq', 'model' => 'groq-judge-model'],
            'extract_resume_technologies' => ['provider' => 'gemini'],
        ]);
    }

    public function test_a_task_uses_its_provider_default_model(): void
    {
        $model = $this->resolver->resolve(LlmTask::GeneratePullRequest);

        $this->assertSame('gemini', $model->provider);
        $this->assertSame('gemini-model', $model->model);
    }

    public function test_a_task_can_override_the_provider_model(): void
    {
        $model = $this->resolver->resolve(LlmTask::JudgeReviewExplanations);

        $this->assertSame('groq', $model->provider);
        $this->assertSame('groq-judge-model', $model->model);
    }

    public function test_a_local_only_task_uses_the_local_provider_even_when_configured_remote(): void
    {
        $model = $this->resolver->resolve(LlmTask::ExtractResumeTechnologies);

        $this->assertSame('ollama', $model->provider);
        $this->assertSame('local-model', $model->model);
    }

    public function test_the_local_model_of_a_remote_task_is_the_local_default(): void
    {
        $model = $this->resolver->localFor(LlmTask::GeneratePullRequest);

        $this->assertSame('ollama', $model->provider);
        $this->assertSame('local-model', $model->model);
    }

    public function test_the_local_model_of_a_local_task_keeps_its_model_override(): void
    {
        $resolver = $this->resolverWithTasks(['write_report_text' => ['provider' => 'ollama', 'model' => 'local-report-model']]);

        $model = $resolver->localFor(LlmTask::WriteReportText);

        $this->assertSame('local-report-model', $model->model);
    }

    public function test_the_local_model_ignores_a_broken_remote_configuration(): void
    {
        $resolver = $this->resolverWithTasks(['generate_pull_request' => ['provider' => 'unknown']]);

        $model = $resolver->localFor(LlmTask::GeneratePullRequest);

        $this->assertSame('local-model', $model->model);
    }

    public function test_the_default_model_of_a_provider_comes_from_its_config(): void
    {
        $model = $this->resolver->defaultModelOf('groq');

        $this->assertSame('groq', $model->provider);
        $this->assertSame('groq-model', $model->model);
    }

    public function test_the_default_model_of_an_unknown_provider_fails_clearly(): void
    {
        $this->expectException(LlmConfigurationException::class);

        $this->resolver->defaultModelOf('unknown');
    }

    public function test_a_model_of_the_local_provider_is_local(): void
    {
        $this->assertTrue($this->resolver->isLocal($this->resolver->localFor(LlmTask::WriteReportText)));
    }

    public function test_a_model_of_a_remote_provider_is_not_local(): void
    {
        $this->assertFalse($this->resolver->isLocal($this->resolver->resolve(LlmTask::GeneratePullRequest)));
    }

    public function test_it_refuses_to_validate_with_the_same_model_that_generates(): void
    {
        $resolver = $this->resolverWithTasks([
            'generate_pull_request' => ['provider' => 'gemini'],
            'review_pull_request_blind' => ['provider' => 'gemini'],
        ]);

        $this->expectException(SameModelValidationException::class);

        $resolver->resolve(LlmTask::ReviewPullRequestBlind);
    }

    public function test_a_validation_may_use_the_same_provider_with_another_model(): void
    {
        $resolver = $this->resolverWithTasks([
            'generate_pull_request' => ['provider' => 'gemini'],
            'review_pull_request_blind' => ['provider' => 'gemini', 'model' => 'another-gemini-model'],
        ]);

        $model = $resolver->resolve(LlmTask::ReviewPullRequestBlind);

        $this->assertSame('another-gemini-model', $model->model);
    }

    public function test_the_audit_refuses_the_model_that_judged_the_review(): void
    {
        $resolver = $this->resolverWithTasks([
            'generate_pull_request' => ['provider' => 'gemini'],
            'judge_review_explanations' => ['provider' => 'groq'],
            'audit_evaluation' => ['provider' => 'groq'],
        ]);

        $this->expectException(SameModelValidationException::class);

        $resolver->resolve(LlmTask::AuditEvaluation);
    }

    public function test_it_fails_clearly_when_a_task_is_not_configured(): void
    {
        $this->expectException(LlmConfigurationException::class);

        $this->resolver->resolve(LlmTask::WriteReportText);
    }

    public function test_it_fails_clearly_when_the_provider_is_unknown(): void
    {
        $resolver = $this->resolverWithTasks(['generate_pull_request' => ['provider' => 'unknown']]);

        $this->expectException(LlmConfigurationException::class);

        $resolver->resolve(LlmTask::GeneratePullRequest);
    }

    public function test_it_fails_clearly_when_no_model_is_configured(): void
    {
        $resolver = new LlmModelResolver(
            ['generate_pull_request' => ['provider' => 'gemini']],
            ['gemini' => ['model' => ''], 'ollama' => ['model' => 'local-model']],
            'ollama',
        );

        $this->expectException(LlmConfigurationException::class);

        $resolver->resolve(LlmTask::GeneratePullRequest);
    }

    /**
     * @param  array<string, array{provider: string, model?: string}>  $tasks
     */
    private function resolverWithTasks(array $tasks): LlmModelResolver
    {
        return new LlmModelResolver($tasks, self::PROVIDERS, 'ollama');
    }
}
