<?php

declare(strict_types=1);

namespace App\UseCases\Profile;

use App\Data\XpBar;
use App\Repositories\TrainingSettingsRepository;
use App\Repositories\XpTransactionRepository;

/**
 * The XP bar of my current level: the XP since I entered it, out of the bar size of the level (config/xp.php).
 */
final class FindXpBar
{
    public function __construct(
        private readonly TrainingSettingsRepository $settings,
        private readonly XpTransactionRepository $transactions,
    ) {}

    public function execute(): XpBar
    {
        $settings = $this->settings->current();
        $level = $settings->currentLevel();

        return new XpBar(
            $level,
            $this->transactions->balance($settings->track, $level, $settings->level_started_at?->toImmutable()),
            (int) config("xp.bar_size.{$level->value}", 0),
        );
    }
}
