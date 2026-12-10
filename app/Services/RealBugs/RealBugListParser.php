<?php

declare(strict_types=1);

namespace App\Services\RealBugs;

use App\Data\RealBugListEntry;
use InvalidArgumentException;

/**
 * Reads the list of real bugs: one "link | project | license [| pasted file]" per line; "#" starts a comment.
 */
final class RealBugListParser
{
    /**
     * @param  string  $folder  Where the list is: the pasted files are relative to it.
     * @return list<RealBugListEntry>
     *
     * @throws InvalidArgumentException naming the first wrong line.
     */
    public function parse(string $text, string $folder): array
    {
        $entries = [];

        foreach (preg_split('/\R/', $text) ?: [] as $index => $line) {
            $line = trim($line);

            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }

            $columns = array_map('trim', explode('|', $line));
            $lineNumber = $index + 1;

            if (count($columns) < 3 || count($columns) > 4 || in_array('', $columns, true)) {
                throw new InvalidArgumentException("Line {$lineNumber}: expected \"link | project | license [| pasted file]\".");
            }

            if (filter_var($columns[0], FILTER_VALIDATE_URL) === false || ! str_starts_with($columns[0], 'https://')) {
                throw new InvalidArgumentException("Line {$lineNumber}: \"{$columns[0]}\" is not an https link.");
            }

            $entries[] = new RealBugListEntry($columns[0], $columns[1], $columns[2], isset($columns[3]) ? rtrim($folder, '/').'/'.$columns[3] : null);
        }

        return $entries;
    }
}
