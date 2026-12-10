<?php

declare(strict_types=1);

namespace App\Services\TrainingCodebase;

use App\Infrastructure\TrainingCodebase\TrainingCodebaseFiles;

/**
 * What the LLM sees of the training codebase (spec 5.5): the ARCHITECTURE.md and only the files of the modules
 * involved, up to a size limit to save tokens. Files that do not fit are named, so the LLM knows they exist.
 */
final class CodebaseContextBuilder
{
    public function __construct(private readonly TrainingCodebaseFiles $files) {}

    /**
     * @param  list<string>  $modules
     */
    public function build(array $modules): string
    {
        $limit = (int) config('training_codebase.context_max_characters');
        // The conventions always go: without them the context problems cannot be judged.
        $context = $this->section('ARCHITECTURE.md', (string) $this->files->read('ARCHITECTURE.md'));
        $omitted = [];

        foreach ($modules as $module) {
            foreach ($this->files->moduleFiles($module) as $path => $content) {
                $section = $this->section($path, $content);

                if (mb_strlen($context) + mb_strlen($section) > $limit) {
                    $omitted[] = $path;

                    continue;
                }

                $context .= $section;
            }
        }

        if ($omitted !== []) {
            $context .= "Other files of these modules, not shown:\n- ".implode("\n- ", $omitted)."\n";
        }

        return $context;
    }

    private function section(string $path, string $content): string
    {
        return "=== {$path} ===\n".rtrim($content)."\n\n";
    }
}
