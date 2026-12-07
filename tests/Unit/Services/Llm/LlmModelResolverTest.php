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
    private LlmModelResolver $resolver;

    protected function setUp(): void
    {
        parent::setUp();

        $this->resolver = new LlmModelResolver([
            'generator' => ['provider' => 'gemini', 'model' => 'gemini-model'],
            'validator' => ['provider' => 'groq', 'model' => 'groq-model'],
        ]);
    }

    public function test_generation_tasks_use_the_generator_model(): void
    {
        $model = $this->resolver->resolve(LlmTask::GeneratePullRequest);

        $this->assertSame('gemini', $model->provider);
        $this->assertSame('gemini-model', $model->model);
    }

    public function test_validation_tasks_use_the_validator_model(): void
    {
        $model = $this->resolver->resolve(LlmTask::ReviewPullRequestBlind);

        $this->assertSame('groq', $model->provider);
        $this->assertSame('groq-model', $model->model);
    }

    public function test_it_refuses_to_validate_with_the_same_model_that_generates(): void
    {
        $resolver = new LlmModelResolver([
            'generator' => ['provider' => 'gemini', 'model' => 'gemini-model'],
            'validator' => ['provider' => 'gemini', 'model' => 'gemini-model'],
        ]);

        $this->expectException(SameModelValidationException::class);

        $resolver->resolve(LlmTask::JudgeReviewExplanations);
    }

    public function test_it_fails_clearly_when_a_role_is_not_configured(): void
    {
        $resolver = new LlmModelResolver([
            'generator' => ['provider' => 'gemini', 'model' => 'gemini-model'],
        ]);

        $this->expectException(LlmConfigurationException::class);

        $resolver->resolve(LlmTask::ReviewPullRequestBlind);
    }
}
