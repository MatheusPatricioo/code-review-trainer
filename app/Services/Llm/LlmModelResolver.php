<?php

declare(strict_types=1);

namespace App\Services\Llm;

use App\Data\LlmModel;
use App\Enums\LlmRole;
use App\Enums\LlmTask;
use App\Exceptions\LlmConfigurationException;
use App\Exceptions\SameModelValidationException;

/**
 * Picks the provider and model for a task and keeps validation away from the generator.
 */
final class LlmModelResolver
{
    /**
     * @param  array<string, array{provider?: string, model?: string}>  $rolesConfig  The "roles" section of config/llm.php.
     */
    public function __construct(private readonly array $rolesConfig) {}

    public function resolve(LlmTask $task): LlmModel
    {
        $model = $this->modelFor($task->role());

        if ($task->role() === LlmRole::Validator && $model->isSameAs($this->modelFor(LlmRole::Generator))) {
            throw SameModelValidationException::for($model);
        }

        return $model;
    }

    private function modelFor(LlmRole $role): LlmModel
    {
        $roleConfig = $this->rolesConfig[$role->value] ?? [];

        if (empty($roleConfig['provider']) || empty($roleConfig['model'])) {
            throw LlmConfigurationException::missingRole($role->value);
        }

        return new LlmModel($roleConfig['provider'], $roleConfig['model']);
    }
}
