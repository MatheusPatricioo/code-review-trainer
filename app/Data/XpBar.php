<?php

declare(strict_types=1);

namespace App\Data;

use App\Enums\Level;

/**
 * The XP bar of my current level (spec, section 8.8).
 */
final readonly class XpBar
{
    public function __construct(
        public Level $level,
        public int $balance,
        public int $size,
    ) {}

    public function percent(): int
    {
        return $this->size <= 0 ? 0 : (int) min(100, floor($this->balance * 100 / $this->size));
    }

    /**
     * A full bar is one more way to unlock the level exam.
     */
    public function isFull(): bool
    {
        return $this->size > 0 && $this->balance >= $this->size;
    }
}
