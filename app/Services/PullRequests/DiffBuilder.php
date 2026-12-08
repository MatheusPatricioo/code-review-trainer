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
            $fileDiff = $this->differFor($file)->diff($file->before, $file->after);

            if ($fileDiff !== '') {
                $diff .= "diff --git a/{$file->path} b/{$file->path}\n".$fileDiff;
            }
        }

        return $diff;
    }

    private function differFor(PullRequestFile $file): Differ
    {
        return new Differ(new StrictUnifiedDiffOutputBuilder([
            'fromFile' => $file->status === 'added' ? '/dev/null' : "a/{$file->path}",
            'toFile' => $file->status === 'deleted' ? '/dev/null' : "b/{$file->path}",
            'contextLines' => self::CONTEXT_LINES,
        ]));
    }
}
