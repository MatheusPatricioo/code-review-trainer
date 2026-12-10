<?php

declare(strict_types=1);

namespace App\Data;

/**
 * One line of the list of real bugs I picked: link, project, license and, optionally, the fix pasted in a file.
 */
final readonly class RealBugListEntry
{
    public function __construct(
        public string $url,
        public string $project,
        public string $license,
        public ?string $pastedFilePath,
    ) {}
}
