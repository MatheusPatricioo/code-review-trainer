<?php

declare(strict_types=1);

namespace App\Data;

use App\Enums\Level;

/**
 * Where I am in the main track: the level and the difficulty inside it. The title comes from it.
 */
final readonly class TrackPosition
{
    public function __construct(
        public Level $level,
        public int $difficulty,
    ) {}
}
