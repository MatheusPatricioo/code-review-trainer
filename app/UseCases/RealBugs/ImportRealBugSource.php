<?php

declare(strict_types=1);

namespace App\UseCases\RealBugs;

use App\Data\RealBugListEntry;
use App\Exceptions\RealBugSourceUnavailableException;
use App\Infrastructure\RealBugs\GitHubFixReader;
use App\Models\RealBugSource;
use App\Repositories\RealBugSourceRepository;
use Illuminate\Support\Facades\File;

final class ImportRealBugSource
{
    public function __construct(
        private readonly GitHubFixReader $fixReader,
        private readonly ClassifyRealBug $classify,
        private readonly RealBugSourceRepository $sources,
    ) {}

    /**
     * @return RealBugSource|null null when the link was already imported.
     *
     * @throws RealBugSourceUnavailableException
     */
    public function execute(RealBugListEntry $entry): ?RealBugSource
    {
        if ($this->sources->existsForUrl($entry->url)) {
            return null;
        }

        $content = $this->content($entry);

        return $this->sources->create($entry, $content, $this->classify->execute($content));
    }

    private function content(RealBugListEntry $entry): string
    {
        if ($entry->pastedFilePath === null) {
            return $this->fixReader->read($entry->url);
        }

        if (! File::isFile($entry->pastedFilePath)) {
            throw new RealBugSourceUnavailableException("The pasted file {$entry->pastedFilePath} does not exist.");
        }

        return trim(File::get($entry->pastedFilePath));
    }
}
