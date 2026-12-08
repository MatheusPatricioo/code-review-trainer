<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Exceptions\LlmConfigurationException;
use App\Exceptions\LlmRequestFailedException;
use App\UseCases\Llm\PingLlmProvider;
use Illuminate\Console\Command;

final class LlmPingCommand extends Command
{
    protected $signature = 'llm:ping {provider : A provider from config/llm.php (gemini, groq, openrouter, anthropic, ollama)}';

    protected $description = 'Send a short question to one LLM provider and show the answer, the model and the time';

    public function handle(PingLlmProvider $pingProvider): int
    {
        $startedAt = microtime(true);

        try {
            $response = $pingProvider->execute((string) $this->argument('provider'));
        } catch (LlmConfigurationException|LlmRequestFailedException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->info(trim($response->content));
        $this->line(sprintf(
            '%s / %s answered in %.1f seconds.',
            $response->provider,
            $response->model,
            microtime(true) - $startedAt,
        ));

        return self::SUCCESS;
    }
}
