<?php

declare(strict_types=1);

namespace App\Services\PullRequests;

use App\Data\PullRequestFile;

/**
 * The files of a pull request as the LLM reads them: a "File: path (status)" header and the numbered lines.
 * A deleted file is only listed, since nothing in it can be commented.
 */
final class PullRequestFilesText
{
    public function __construct(private readonly NumberedCode $numberedCode) {}

    /**
     * @param  list<PullRequestFile>  $files
     */
    public function format(array $files): string
    {
        return implode("\n\n", array_map(
            fn (PullRequestFile $file): string => $file->status === 'deleted'
                ? "File: {$file->path} (deleted)"
                : "File: {$file->path} ({$file->status})\n".$this->numberedCode->format($file->after),
            $files,
        ));
    }
}
