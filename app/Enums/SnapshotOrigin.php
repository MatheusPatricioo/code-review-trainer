<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * What saved a skill profile snapshot (spec 9.2).
 */
enum SnapshotOrigin: string
{
    case Placement = 'placement';
    case Regular = 'regular';
    case LevelExam = 'level_exam';
}
