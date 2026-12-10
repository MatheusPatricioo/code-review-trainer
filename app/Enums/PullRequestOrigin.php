<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Where the problem came from (spec 5.6): written by the AI or adapted from a real public bug fix.
 */
enum PullRequestOrigin: string
{
    case Generated = 'generated';
    case RealBug = 'real_bug';
}
