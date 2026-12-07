<?php

declare(strict_types=1);

namespace App\Services\PullRequests;

use Illuminate\Support\Arr;

/**
 * Picks the domain of the next pull request, never repeating the previous one (unless it is the only domain).
 */
final class DomainPicker
{
    /**
     * @param  list<string>  $domains
     */
    public function pick(array $domains, ?string $previousDomain): string
    {
        $candidates = array_values(array_filter($domains, fn (string $domain): bool => $domain !== $previousDomain));

        return (string) Arr::random($candidates === [] ? $domains : $candidates);
    }
}
