<?php

declare(strict_types=1);

namespace App\Services\PullRequests;

use App\Data\PullRequestFile;
use SebastianBergmann\Diff\Differ;
use SebastianBergmann\Diff\Output\StrictUnifiedDiffOutputBuilder;

/**
 * Builds the unified diff of a pull request in PHP from each file's before and after (never by the LLM).
 */
final class DiffBuilder
{
    private const int CONTEXT_LINES = 3;

    /**
     * @param  list<PullRequestFile>  $files
     */
    public function build(array $files): string
    {
        $diff = '';

        foreach ($files as $file) {
            $diff .= $this->fileDiff($file, self::CONTEXT_LINES);
        }

        return $diff;
    }

    /**
     * The diff of one file with every unchanged line as context, so the review page shows the whole file.
     */
    public function buildForDisplay(PullRequestFile $file): string
    {
        $longestSide = max(substr_count($file->before, "\n"), substr_count($file->after, "\n")) + 1;

        return $this->fileDiff($file, $longestSide);
    }

    private function fileDiff(PullRequestFile $file, int $contextLines): string
    {
        $fileDiff = $this->differFor($file, $contextLines)->diff($file->before, $file->after);

        return $fileDiff === '' ? '' : "diff --git a/{$file->path} b/{$file->path}\n".$fileDiff;
    }

    private function differFor(PullRequestFile $file, int $contextLines): Differ
    {
        return new Differ(new StrictUnifiedDiffOutputBuilder([
            'fromFile' => $file->status === 'added' ? '/dev/null' : "a/{$file->path}",
            'toFile' => $file->status === 'deleted' ? '/dev/null' : "b/{$file->path}",
            'contextLines' => $contextLines,
        ]));
    }
}
