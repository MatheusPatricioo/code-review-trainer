<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * The promotion criteria measured from the reviews of the current level (spec, section 8.4). The level exam is the last step.
 */
enum PromotionCriterion: string
{
    case Average = 'average';
    case Domains = 'domains';
    case FalsePositives = 'false_positives';

    public function label(): string
    {
        return match ($this) {
            self::Average => 'Média nos últimos PRs do nível',
            self::Domains => 'Domínio mais fraco',
            self::FalsePositives => 'Taxa de falsos positivos',
        };
    }
}
