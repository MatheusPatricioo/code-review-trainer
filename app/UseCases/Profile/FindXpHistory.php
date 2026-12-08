<?php

declare(strict_types=1);

namespace App\UseCases\Profile;

use App\Models\XpTransaction;
use App\Repositories\TrainingSettingsRepository;
use App\Repositories\XpTransactionRepository;

/**
 * The XP gains and losses of my current level, oldest first, for the XP chart of the dashboard (spec, section 8.8).
 */
final class FindXpHistory
{
    public function __construct(
        private readonly TrainingSettingsRepository $settings,
        private readonly XpTransactionRepository $transactions,
    ) {}

    /**
     * @return list<XpTransaction>
     */
    public function execute(): array
    {
        $settings = $this->settings->current();

        return $this->transactions->history($settings->track, $settings->currentLevel(), $settings->level_started_at?->toImmutable());
    }
}
