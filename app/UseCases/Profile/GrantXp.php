<?php

declare(strict_types=1);

namespace App\UseCases\Profile;

use App\Data\XpAward;
use App\Enums\Level;
use App\Enums\Track;
use App\Enums\XpSource;
use App\Models\XpTransaction;
use App\Repositories\TrainingSettingsRepository;
use App\Repositories\XpTransactionRepository;
use App\Services\Profile\XpCalculator;

/**
 * Records an XP award on a track and level (spec, section 8.8). The bar of the current level counts only since I entered
 * it, the balance never goes below zero, and each source gives XP only once. Losing XP never demotes.
 */
final class GrantXp
{
    public function __construct(
        private readonly XpTransactionRepository $transactions,
        private readonly TrainingSettingsRepository $settings,
        private readonly XpCalculator $calculator,
    ) {}

    public function execute(Track $track, Level $level, XpSource $source, int $sourceId, XpAward $award): ?XpTransaction
    {
        if ($this->transactions->exists($source, $sourceId)) {
            return null;
        }

        $settings = $this->settings->current();
        $isCurrentLevel = $settings->track === $track && $settings->currentLevel() === $level;
        $balance = $this->transactions->balance($track, $level, $isCurrentLevel ? $settings->level_started_at?->toImmutable() : null);

        return $this->transactions->create($track, $level, $source, $sourceId, $award, $this->calculator->balanceAfter($balance, $award));
    }
}
