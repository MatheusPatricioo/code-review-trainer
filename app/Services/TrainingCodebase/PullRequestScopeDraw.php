<?php

declare(strict_types=1);

namespace App\Services\TrainingCodebase;

use App\Enums\Level;
use Closure;

/**
 * Decides in PHP whether a pull request changes the training codebase or stays isolated (spec 5.5), by the share
 * configured for the level. Domains that do not fit the project (e.g. CI files) always stay isolated.
 */
final class PullRequestScopeDraw
{
    /** @var Closure(): float */
    private readonly Closure $randomFraction;

    /**
     * @param  array<string, float>  $shareByLevel  Level value => share of training codebase pull requests, from 0 to 1.
     * @param  array<string, list<string>>  $modulesByDomain  Domain => project modules involved.
     * @param  (Closure(): float)|null  $randomFraction  A number from 0 (inclusive) to 1 (exclusive); random by default.
     */
    public function __construct(
        private readonly array $shareByLevel,
        private readonly array $modulesByDomain,
        ?Closure $randomFraction = null,
    ) {
        $this->randomFraction = $randomFraction ?? fn (): float => random_int(0, PHP_INT_MAX - 1) / PHP_INT_MAX;
    }

    /**
     * The modules involved when the pull request goes to the training codebase; null when it stays isolated.
     *
     * @return list<string>|null
     */
    public function modulesFor(Level $level, string $domain): ?array
    {
        $share = $this->shareByLevel[$level->value] ?? 0.0;

        if ($this->modulesOf($domain) === null || ($this->randomFraction)() >= $share) {
            return null;
        }

        return $this->modulesOf($domain);
    }

    /**
     * The modules of the domain without a draw (a real bug always goes to the project); null when it does not fit.
     *
     * @return list<string>|null
     */
    public function modulesOf(string $domain): ?array
    {
        $modules = $this->modulesByDomain[$domain] ?? [];

        return $modules === [] ? null : $modules;
    }
}
