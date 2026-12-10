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

    public function workingPath(): string
    {
        return (string) config('training_codebase.working_path');
    }
}
