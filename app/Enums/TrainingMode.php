<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Spec, section 4.3: manual keeps the level and difficulty I chose; recommended adjusts them by itself.
 */
enum TrainingMode: string
{
    case Manual = 'manual';
    case Recommended = 'recommended';
}
