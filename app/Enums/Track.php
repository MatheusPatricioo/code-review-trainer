<?php

declare(strict_types=1);

namespace App\Enums;

enum Track: string
{
    case Main = 'main';
    case Ai = 'ai';

    public function label(): string
    {
        return match ($this) {
            self::Main => 'Principal',
            self::Ai => 'Dev IA',
        };
    }

    /**
     * Where a track starts when I open it for the first time.
     */
    public function startingLevel(): Level
    {
        return match ($this) {
            self::Main => Level::from((string) config('training.defaults.level')),
            self::Ai => Level::AiFundamentals,
        };
    }

    /**
     * The levels of this track that have pull requests (the ones I can pick in the settings).
     *
     * @return list<Level>
     */
    public function levelsWithPullRequests(): array
    {
        return array_values(array_filter(Level::ofTrack($this), fn (Level $level): bool => $level->hasPullRequests()));
    }

    /**
     * The domain keys of this track, from config/domains.php (the AI ones come from config/tracks/ai.php).
     *
     * @return list<string>
     */
    public function domains(): array
    {
        return array_keys(config('domains.'.$this->value, []));
    }
}
