<?php

declare(strict_types=1);

namespace App\Data;

/**
 * One item of the review checklist next to the pull request (feature 13): its name and, on Dev 1, what to look for.
 */
final readonly class ChecklistItem
{
    public function __construct(
        public string $label,
        public ?string $hint,
    ) {}
}
