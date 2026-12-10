<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Exceptions\InvalidGeneratedContentException;
use App\Exceptions\InvalidLlmResponseException;
use App\Exceptions\RealBugSourceUnavailableException;
use App\Services\RealBugs\RealBugListParser;
use App\UseCases\RealBugs\ImportRealBugSource;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use InvalidArgumentException;

final class ImportRealBugsCommand extends Command
{
    protected $signature = 'real-bugs:import {file : List with one "link | project | license [| pasted file]" per line}';

    protected $description = 'Import public bug fixes whose pattern is recreated in the training codebase';

    public function handle(RealBugListParser $parser, ImportRealBugSource $import): int
    {
        $file = (string) $this->argument('file');

        if (! File::isFile($file)) {
            $this->error("The list {$file} does not exist.");

            return self::FAILURE;
        }

        try {
            $entries = $parser->parse(File::get($file), dirname($file));
        } catch (InvalidArgumentException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $failed = 0;

        // One bad link does not stop the others.
        foreach ($entries as $entry) {
            try {
                $source = $import->execute($entry);
                $this->line($source === null ? "Already imported: {$entry->url}" : "Imported {$entry->url} as {$source->domain} / {$source->topic}.");
            } catch (RealBugSourceUnavailableException|InvalidLlmResponseException|InvalidGeneratedContentException $exception) {
                $failed++;
                $this->error("Skipped {$entry->url}: {$exception->getMessage()}");
            }
        }

        return $failed === 0 ? self::SUCCESS : self::FAILURE;
    }
}
