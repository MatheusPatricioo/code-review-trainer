<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * The positions that have a title (spec, section 8.7), in order inside each track. Main track: four levels, and the start
 * and the end of dev_1 and dev_2. AI track: its three stages.
 */
enum TitlePosition: string
{
    case Reading = 'reading';
    case Dev1Early = 'dev_1_early';
    case Dev1Late = 'dev_1_late';
    case Dev2Early = 'dev_2_early';
    case Dev2Late = 'dev_2_late';
    case Dev3 = 'dev_3';
    case AiFundamentals = 'ai_fundamentals';
    case AiApplied = 'ai_applied';
    case AiArchitecture = 'ai_architecture';

    public static function of(Level $level, int $difficulty, int $lateFromDifficulty): self
    {
        $isLate = $difficulty >= $lateFromDifficulty;

        return match ($level) {
            Level::Reading => self::Reading,
            Level::Dev1 => $isLate ? self::Dev1Late : self::Dev1Early,
            Level::Dev2 => $isLate ? self::Dev2Late : self::Dev2Early,
            Level::Dev3 => self::Dev3,
            Level::AiFundamentals => self::AiFundamentals,
            Level::AiApplied => self::AiApplied,
            Level::AiArchitecture => self::AiArchitecture,
        };
    }

    public function track(): Track
    {
        return match ($this) {
            self::AiFundamentals, self::AiApplied, self::AiArchitecture => Track::Ai,
            default => Track::Main,
        };
    }

    /**
     * 1 for the first title of the track, counting up.
     */
    public function rank(): int
    {
        return array_search($this, $this->positionsOfTrack(), true) + 1;
    }

    public function next(): ?self
    {
        return $this->positionsOfTrack()[$this->rank()] ?? null;
    }

    /**
     * @return list<self>
     */
    private function positionsOfTrack(): array
    {
        return array_values(array_filter(self::cases(), fn (self $position): bool => $position->track() === $this->track()));
    }
}
