<?php

declare(strict_types=1);

namespace App\Enums;

use LogicException;

/**
 * Levels of the main track (spec, section 4), in order. The AI track levels come with feature 9.
 */
enum Level: string
{
    // First step: reading and tracing code (spec, section 4.0). It has reading exercises, not pull requests.
    case Reading = 'reading';
    case Dev1 = 'dev_1';
    case Dev2 = 'dev_2';
    case Dev3 = 'dev_3';

    public function hasPullRequests(): bool
    {
        return $this !== self::Reading;
    }

    /**
     * What a pull request of this level looks like, for the generation prompt.
     */
    public function generationGuidelines(): string
    {
        return match ($this) {
            self::Reading => throw new LogicException('The reading level has reading exercises, not pull requests.'),
            self::Dev1 => 'Intern to junior reviewer. The diff touches 1 to 2 files and has one main problem. '
                .'Not an easy level: these are the problems a junior must catch to become mid-level.',
            self::Dev2 => 'Mid-level to senior reviewer. The diff may touch several files and have more than one problem: '
                .'subtle bugs that only show when you follow the whole flow, security, performance, modeling, concurrency and architecture.',
            self::Dev3 => 'Specialist reviewer. Same size and subtlety as dev_2, focused on topics that require deep knowledge; '
                .'the reviewer must also explain the wider context and trade-offs.',
        };
    }

    /**
     * Only dev_3 pull requests list the concepts a deep dive is expected to cover (spec, section 4.1).
     */
    public function expectsDeepDive(): bool
    {
        return $this === self::Dev3;
    }
}
