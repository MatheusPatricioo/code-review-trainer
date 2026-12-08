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

    /**
     * The next level with pull requests, or null at the top.
     */
    public function next(): ?self
    {
        return match ($this) {
            self::Reading => self::Dev1,
            self::Dev1 => self::Dev2,
            self::Dev2 => self::Dev3,
            self::Dev3 => null,
        };
    }

    /**
     * The level below with pull requests: an automatic demotion stops at dev_1 (the reading level is never forced).
     */
    public function previousWithPullRequests(): ?self
    {
        return match ($this) {
            self::Reading, self::Dev1 => null,
            self::Dev2 => self::Dev1,
            self::Dev3 => self::Dev2,
        };
    }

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
     * How deep the teaching mode explains a concept to someone of this level (spec, section 7, item 3).
     */
    public function explanationDepth(): string
    {
        return match ($this) {
            self::Reading => throw new LogicException('The reading level has no pull requests, so it has no lessons.'),
            self::Dev1 => 'The trainee is an intern or junior developer. Start from what the code does step by step, '
                .'name the concept, show the smallest example of the problem and of the fix. No jargon without explaining it.',
            self::Dev2 => 'The trainee is a mid-level developer. Skip the basics: explain the mechanism behind the problem, '
                .'when it shows up in real systems, the usual fixes and their trade-offs.',
            self::Dev3 => 'The trainee is a senior developer aiming at specialist. Go deep: internals, edge cases, '
                .'how it behaves under load or concurrency, and how to explain the trade-offs to the team.',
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
