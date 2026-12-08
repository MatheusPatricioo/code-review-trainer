<?php

declare(strict_types=1);

namespace App\Data;

/**
 * Something correct to point out that is not the focus of the pull request: it costs no points.
 */
final readonly class AcceptableAlternative
{
    public function __construct(
        public string $file,
        public LineRange $lines,
        public string $explanation,
    ) {}
}
