<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * The six positions of the main track that have a title (spec, section 8.7), in order: four levels, and the start and
 * the end of dev_1 and dev_2.
 */
enum TitlePosition: string
{
    case Reading = 'reading';
    case Dev1Early = 'dev_1_early';
    case Dev1Late = 'dev_1_late';
    case Dev2Early = 'dev_2_early';
    case Dev2Late = 'dev_2_late';
    case Dev3 = 'dev_3';

    public static function of(Level $level, int $difficulty, int $lateFromDifficulty): self
    {
        $isLate = $difficulty >= $lateFromDifficulty;

        return match ($level) {
            Level::Reading => self::Reading,
            Level::Dev1 => $isLate ? self::Dev1Late : self::Dev1Early,
            Level::Dev2 => $isLate ? self::Dev2Late : self::Dev2Early,
            Level::Dev3 => self::Dev3,
        };
    }

    /**
     * 1 for the first title, 6 for the last.
     */
    public function rank(): int
    {
        return array_search($this, self::cases(), true) + 1;
    }

    public function next(): ?self
    {
        return self::cases()[$this->rank()] ?? null;
    }
}
