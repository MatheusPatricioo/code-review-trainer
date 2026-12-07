<?php

declare(strict_types=1);

namespace App\Providers;

use App\Contracts\LlmClient;
use App\Infrastructure\Llm\RemoteLlmClient;
use App\Services\Llm\LlmModelResolver;
use App\Services\Llm\PromptLoader;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\ServiceProvider;
use Prism\Prism\Prism;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(PromptLoader::class, fn (): PromptLoader => new PromptLoader(resource_path('prompts')));

        $this->app->singleton(LlmModelResolver::class, fn (): LlmModelResolver => new LlmModelResolver(config('llm.roles')));

        $this->app->bind(LlmClient::class, fn (Application $app): RemoteLlmClient => new RemoteLlmClient(
            $app->make(Prism::class),
            $app->make(LlmModelResolver::class),
            (int) config('llm.timeout_seconds'),
        ));
    }

    public function boot(): void
    {
        //
    }
}
