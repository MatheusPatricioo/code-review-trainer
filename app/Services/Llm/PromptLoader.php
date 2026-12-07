<?php

declare(strict_types=1);

namespace App\Services\Llm;

use App\Exceptions\MissingPromptVariableException;
use App\Exceptions\PromptNotFoundException;

/**
 * Reads resources/prompts/{name}.md and fills its {{variable}} placeholders.
 */
final class PromptLoader
{
    public function __construct(private readonly string $promptsDirectory) {}

    /**
     * @param  array<string, string|int>  $variables
     */
    public function load(string $promptName, array $variables): string
    {
        $path = $this->promptsDirectory.'/'.$promptName.'.md';

        if (! is_file($path)) {
            throw PromptNotFoundException::at($path);
        }

        $template = (string) file_get_contents($path);

        return (string) preg_replace_callback(
            '/{{\s*(\w+)\s*}}/',
            function (array $match) use ($promptName, $variables): string {
                $variableName = $match[1];

                if (! array_key_exists($variableName, $variables)) {
                    throw MissingPromptVariableException::for($promptName, $variableName);
                }

                return (string) $variables[$variableName];
            },
            $template,
        );
    }
}
