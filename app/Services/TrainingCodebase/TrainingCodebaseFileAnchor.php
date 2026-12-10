<?php

declare(strict_types=1);

namespace App\Services\TrainingCodebase;

use App\Exceptions\InvalidGeneratedContentException;
use App\Infrastructure\TrainingCodebase\TrainingCodebaseFiles;

/**
 * A training codebase pull request starts from the project as it is: the content before the change comes from the
 * working copy, not from the generator, so the diff and the later apply are always right.
 */
final class TrainingCodebaseFileAnchor
{
    public function __construct(private readonly TrainingCodebaseFiles $files) {}

    /**
     * @param  list<array<string, mixed>>  $filesPayload  The "files" the generator answered.
     * @return list<array<string, mixed>>
     *
     * @throws InvalidGeneratedContentException when a file does not match the project.
     */
    public function anchor(array $filesPayload): array
    {
        return array_map(function (array $file): array {
            $path = trim((string) $file['path']);

            if (! $this->files->isInsideTheProject($path)) {
                throw new InvalidGeneratedContentException("The pull request touches {$path}, outside the training codebase.");
            }

            $current = $this->files->read($path);

            if ($file['status'] === 'added' && $current !== null) {
                throw new InvalidGeneratedContentException("The pull request adds {$path}, which the training codebase already has.");
            }

            if ($file['status'] !== 'added' && $current === null) {
                throw new InvalidGeneratedContentException("The pull request changes {$path}, which the training codebase does not have.");
            }

            return [...$file, 'path' => $path, 'before' => $current ?? ''];
        }, $filesPayload);
    }
}
