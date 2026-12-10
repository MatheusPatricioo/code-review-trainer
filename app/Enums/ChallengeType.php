<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * The AI track challenges that are not pull requests (spec, section 4.2).
 */
enum ChallengeType: string
{
    // "What is tool calling?", "when to use RAG?"
    case Concept = 'concept';
    // "The user wants to ask about their own expenses: tool calling or RAG? Why?"
    case Scenario = 'scenario';

    public function label(): string
    {
        return match ($this) {
            self::Concept => 'Conceito',
            self::Scenario => 'Cenário',
        };
    }
}
