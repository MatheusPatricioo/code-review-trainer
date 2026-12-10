<?php

declare(strict_types=1);

namespace App\Infrastructure\TrainingCodebase;

use Illuminate\Support\Facades\File;

/**
 * The files of the training codebase (spec 5.5): the original in the repository and the working copy that grows
 * with the approved pull requests.
 */
final class TrainingCodebaseFiles
{
    /**
     * The first use starts the working copy from the original; after that it keeps its own state.
     */
    public function ensureWorkingCopy(): void
    {
        if (File::isDirectory($this->workingPath())) {
            return;
        }

        File::copyDirectory((string) config('training_codebase.source_path'), $this->workingPath());
    }

    /**
     * The current content of a file, by its path inside the project; null when it does not exist.
     */
    public function read(string $relativePath): ?string
    {
        $this->ensureWorkingCopy();
        $path = $this->workingPath().'/'.$relativePath;

        return File::isFile($path) ? File::get($path) : null;
    }

    /**
     * Every file of a module (app/Modules/<Module>), by path inside the project, in path order.
     *
     * @return array<string, string>
     */
    public function moduleFiles(string $module): array
    {
        $this->ensureWorkingCopy();
        $moduleDirectory = "app/Modules/{$module}";

        if (! File::isDirectory($this->workingPath().'/'.$moduleDirectory)) {
            return [];
        }

        $files = [];

        foreach (File::allFiles($this->workingPath().'/'.$moduleDirectory) as $file) {
            $files[$moduleDirectory.'/'.str_replace('\\', '/', $file->getRelativePathname())] = $file->getContents();
        }

        ksort($files);

        return $files;
    }

    public function workingPath(): string
    {
        return (string) config('training_codebase.working_path');
    }
}
