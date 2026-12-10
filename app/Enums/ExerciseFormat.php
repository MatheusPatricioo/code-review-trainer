<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Feature 12: how a code exercise is shown, from the most scaffolded to writing everything. The scaffolding fades
 * as I get it right.
 */
enum ExerciseFormat: string
{
    case Blocks = 'blocks';
    case Gaps = 'gaps';
    case Skeleton = 'skeleton';
    case Free = 'free';

    public static function defaultFor(Level $level): self
    {
        return match ($level) {
            Level::Reading => self::Blocks,
            Level::Dev1, Level::AiFundamentals => self::Gaps,
            Level::Dev2, Level::AiApplied => self::Skeleton,
            Level::Dev3, Level::AiArchitecture => self::Free,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Blocks => 'Blocos',
            self::Gaps => 'Lacunas',
            self::Skeleton => 'Esqueleto',
            self::Free => 'Editor livre',
        };
    }

    public function harder(): ?self
    {
        return self::cases()[$this->rank() + 1] ?? null;
    }

    public function easier(): ?self
    {
        return self::cases()[$this->rank() - 1] ?? null;
    }

    public function isHarderThan(self $other): bool
    {
        return $this->rank() > $other->rank();
    }

    private function rank(): int
    {
        return (int) array_search($this, self::cases(), true);
    }
}
