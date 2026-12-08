<?php

declare(strict_types=1);

namespace App\Services\Llm;

use App\Data\LlmModel;
use App\Enums\LlmTask;
use App\Exceptions\LlmConfigurationException;
use App\Exceptions\SameModelValidationException;

/**
 * Picks the provider and model for a task, keeps local-only tasks local
 * and keeps every check away from the model whose output it checks.
 */
final class LlmModelResolver
{
    /**
     * @param  array<string, array{provider?: string, model?: string|null}>  $tasksConfig  The "tasks" section of config/llm.php.
     * @param  array<string, array{model?: string|null}>  $providersConfig  The "providers" section of config/llm.php.
     */
    public function __construct(
        private readonly array $tasksConfig,
        private readonly array $providersConfig,
        private readonly string $localProvider,
    ) {}

    public function resolve(LlmTask $task): LlmModel
    {
        if ($task->isLocalOnly()) {
            return $this->localFor($task);
        }

        $model = $this->configuredModel($task);

        foreach ($task->checkedTasks() as $checkedTask) {
            if ($model->isSameAs($this->configuredModel($checkedTask))) {
                throw SameModelValidationException::for($task, $checkedTask, $model);
            }
        }

        return $model;
    }

    /**
     * The local model for a task: its own model when the task is configured on the local provider,
     * otherwise the local default. Never fails because of a broken remote configuration (that is when fallback matters).
     */
    public function localFor(LlmTask $task): LlmModel
    {
        $taskConfig = $this->tasksConfig[$task->value] ?? [];
        $isConfiguredLocal = ($taskConfig['provider'] ?? null) === $this->localProvider;

        return $this->modelOf($this->localProvider, $isConfiguredLocal ? ($taskConfig['model'] ?? null) : null);
    }

    /**
     * The default model of a provider, without any task (used to check a provider directly).
     */
    public function defaultModelOf(string $provider): LlmModel
    {
        return $this->modelOf($provider, null);
    }

    public function isLocal(LlmModel $model): bool
    {
        return $model->provider === $this->localProvider;
    }

    private function configuredModel(LlmTask $task): LlmModel
    {
        $taskConfig = $this->tasksConfig[$task->value] ?? [];

        if (empty($taskConfig['provider'])) {
            throw LlmConfigurationException::missingTask($task);
        }

        return $this->modelOf($taskConfig['provider'], $taskConfig['model'] ?? null);
    }

    private function modelOf(string $provider, ?string $modelOverride): LlmModel
    {
        if (! array_key_exists($provider, $this->providersConfig)) {
            throw LlmConfigurationException::unknownProvider($provider);
        }

        $model = $modelOverride ?: ($this->providersConfig[$provider]['model'] ?? null);

        if (empty($model)) {
            throw LlmConfigurationException::missingModel($provider);
        }

        return new LlmModel($provider, $model);
    }
}
