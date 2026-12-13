<?php

declare(strict_types=1);

namespace App\Infrastructure\TrainingCodebase;

use Illuminate\Support\Facades\File;
use InvalidArgumentException;
use Symfony\Component\Finder\SplFileInfo;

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
        $path = $this->absolutePath($relativePath);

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

    /**
     * Every file of the project, by path inside it, in path order.
     *
     * @return list<string>
     */
    public function allPaths(): array
    {
        $this->ensureWorkingCopy();
        $paths = array_map(
            fn (SplFileInfo $file): string => str_replace('\\', '/', $file->getRelativePathname()),
            File::allFiles($this->workingPath()),
        );
        sort($paths);

        return $paths;
    }

    public function write(string $relativePath, string $content): void
    {
        $path = $this->absolutePath($relativePath);
        File::ensureDirectoryExists(dirname($path));
        File::put($path, $content);
    }

    public function delete(string $relativePath): void
    {
        File::delete($this->absolutePath($relativePath));
    }

    /**
     * Back to the original project: every applied pull request is gone.
     */
    public function reset(): void
    {
        File::deleteDirectory($this->workingPath());
        $this->ensureWorkingCopy();
    }

    /**
     * Paths come from the LLM and from requests: only plain relative paths inside the project are accepted.
     */
    public function isInsideTheProject(string $relativePath): bool
    {
        return $relativePath !== ''
            && ! str_starts_with($relativePath, '/')
            && ! str_contains($relativePath, '\\')
            && ! str_contains($relativePath, "\0")
            && ! preg_match('/^[A-Za-z]:/', $relativePath)
            && ! in_array('..', explode('/', $relativePath), true);
    }

    public function workingPath(): string
    {
        return (string) config('training_codebase.working_path');
    }

    /**
     * @throws InvalidArgumentException when the path leaves the project.
     *
     * @psalm-taint-escape file
     */
    private function absolutePath(string $relativePath): string
    {
        if (! $this->isInsideTheProject($relativePath)) {
            throw new InvalidArgumentException("The path {$relativePath} is outside the training codebase.");
        }

        $this->ensureWorkingCopy();

        return $this->workingPath().'/'.$relativePath;
    }
}
