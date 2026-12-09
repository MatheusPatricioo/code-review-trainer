<?php

declare(strict_types=1);

namespace App\Enums;

use LogicException;

/**
 * Levels of both tracks, in order inside each track: the main track (spec, section 4) and the AI track (section 4.2).
 */
enum Level: string
{
    // First step of the main track: reading and tracing code (spec, section 4.0). It has reading exercises, not pull requests.
    case Reading = 'reading';
    case Dev1 = 'dev_1';
    case Dev2 = 'dev_2';
    case Dev3 = 'dev_3';

    case AiFundamentals = 'ai_fundamentals';
    case AiApplied = 'ai_applied';
    case AiArchitecture = 'ai_architecture';

    /**
     * The short name shown on screen.
     */
    public function label(): string
    {
        return match ($this) {
            self::Reading => 'Leitura',
            self::Dev1 => 'Dev 1',
            self::Dev2 => 'Dev 2',
            self::Dev3 => 'Dev 3',
            self::AiFundamentals => 'IA Fundamentos',
            self::AiApplied => 'IA Aplicada',
            self::AiArchitecture => 'IA Arquitetura',
        };
    }

    /**
     * The levels of one track, in order.
     *
     * @return list<self>
     */
    public static function ofTrack(Track $track): array
    {
        return array_values(array_filter(self::cases(), fn (self $level): bool => $level->track() === $track));
    }

    public function track(): Track
    {
        return match ($this) {
            self::Reading, self::Dev1, self::Dev2, self::Dev3 => Track::Main,
            self::AiFundamentals, self::AiApplied, self::AiArchitecture => Track::Ai,
        };
    }

    /**
     * The next level of the same track, or null at the top.
     */
    public function next(): ?self
    {
        $levels = self::ofTrack($this->track());

        return $levels[array_search($this, $levels, true) + 1] ?? null;
    }

    /**
     * The level below with pull requests: an automatic demotion stops at the first level with pull requests
     * (the reading level is never forced).
     */
    public function previousWithPullRequests(): ?self
    {
        $levels = self::ofTrack($this->track());
        $previous = $levels[array_search($this, $levels, true) - 1] ?? null;

        return $previous?->hasPullRequests() === true ? $previous : null;
    }

    /**
     * The first level with pull requests of each track: small pull requests with one main problem.
     */
    public function isEntryLevel(): bool
    {
        return $this === self::Dev1 || $this === self::AiFundamentals;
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
            self::AiFundamentals => 'Reviewer learning AI concepts. The diff integrates an LLM in a small, readable way (1 to 2 files) '
                .'and has one main problem that shows whether the reviewer understands the concept behind it.',
            self::AiApplied => 'Reviewer of real code that integrates an LLM into a system (Laravel with Prism): tool calling, '
                .'structured output, RAG, agents. The diff may touch several files and have more than one problem.',
            self::AiArchitecture => 'Specialist reviewer of AI in production: architecture, cost, latency, fallback, observability '
                .'and security of LLM calls. Subtle problems; the reviewer must also explain the trade-offs.',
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
            self::AiFundamentals => 'The trainee is a developer new to AI. Define the concept in plain words, say when to use it '
                .'and when not to, and show one small concrete example. No jargon without explaining it.',
            self::AiApplied => 'The trainee already knows the AI concepts. Explain how the concept shows up in code that integrates '
                .'an LLM, what goes wrong in practice and how to fix it.',
            self::AiArchitecture => 'The trainee designs AI features for production. Go deep: architecture, cost, latency, '
                .'failure modes, security and how to explain the trade-offs to the team.',
        };
    }

    /**
     * The top level of each track lists the concepts a deep dive is expected to cover (spec, sections 4.1 and 4.2).
     */
    public function expectsDeepDive(): bool
    {
        return $this === self::Dev3 || $this === self::AiArchitecture;
    }
}
