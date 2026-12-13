<?php

declare(strict_types=1);

namespace App\Services\Reviews;

use App\Data\ChecklistItem;
use App\Data\DomainOutcome;
use App\Enums\Level;

/**
 * The review checklist that fades away (feature 13), like the scaffolding of the exercises: Dev 1 sees each item
 * with what to look for, Dev 2 only the names, Dev 3 nothing. An item disappears after a streak of reviews without
 * a mistake in its area and comes back with the next mistake there.
 */
final class ReviewChecklist
{
    /**
     * @param  array<string, array{label: string, hint: string, domains: list<string>}>  $items  config/review.php
     */
    public function __construct(
        private readonly array $items,
        private readonly int $streakToHide,
    ) {}

    /**
     * @param  list<DomainOutcome>  $outcomesNewestFirst  my evaluated reviews of the track
     * @return list<ChecklistItem>
     */
    public function for(Level $level, array $outcomesNewestFirst): array
    {
        if ($level !== Level::Dev1 && $level !== Level::Dev2) {
            return [];
        }

        $visible = array_filter($this->items, fn (array $item): bool => ! $this->mastered($item['domains'], $outcomesNewestFirst));

        return array_values(array_map(fn (array $item): ChecklistItem => new ChecklistItem($item['label'], $level === Level::Dev1 ? $item['hint'] : null), $visible));
    }

    /**
     * @param  list<string>  $domains
     * @param  list<DomainOutcome>  $outcomesNewestFirst
     */
    private function mastered(array $domains, array $outcomesNewestFirst): bool
    {
        $ofArea = array_filter($outcomesNewestFirst, fn (DomainOutcome $outcome): bool => in_array($outcome->domain, $domains, true));
        $latest = array_slice($ofArea, 0, $this->streakToHide);

        return count($latest) === $this->streakToHide
            && array_filter($latest, fn (DomainOutcome $outcome): bool => ! $outcome->passed) === [];
    }
}
