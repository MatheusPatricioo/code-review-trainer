<?php

declare(strict_types=1);

namespace App\Services\PullRequests;

/**
 * Interleaving (feature 13): never more than maxInARow pull requests of the same domain in a row. Decides in PHP
 * which domains the next pull request may use; when the focus leaves nothing else, the focus wins.
 */
final class DomainInterleaver
{
    public function __construct(private readonly int $maxInARow) {}

    /**
     * @param  list<string>  $focusDomains  my focus domains; empty means every domain of the track
     * @param  list<string>  $trackDomains  every domain of the track
     * @param  list<string>  $latestDomains  the domains of my latest reviews, newest first
     * @return list<string> the domains the next pull request may use; empty means any
     */
    public function allowedDomains(array $focusDomains, array $trackDomains, array $latestDomains): array
    {
        $latest = array_slice($latestDomains, 0, $this->maxInARow);

        if (count($latest) < $this->maxInARow || count(array_unique($latest)) > 1) {
            return $focusDomains;
        }

        $allowed = array_values(array_diff($focusDomains === [] ? $trackDomains : $focusDomains, [$latest[0]]));

        return $allowed === [] ? $focusDomains : $allowed;
    }
}
