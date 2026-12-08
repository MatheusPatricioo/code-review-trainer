<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * The 8 points of the skill radar (spec, section 8.6). The domains of each area and its label are in config/profile.php.
 */
enum SkillArea: string
{
    case Fundamentals = 'fundamentals';
    case CodeDesign = 'code_design';
    case Architecture = 'architecture';
    case Database = 'database';
    case Security = 'security';
    case Concurrency = 'concurrency';
    case Infra = 'infra';
    case Ai = 'ai';

    public function label(): string
    {
        return (string) config("profile.areas.{$this->value}.label");
    }

    /**
     * @return list<string>
     */
    public function domains(): array
    {
        return array_values(config("profile.areas.{$this->value}.domains", []));
    }
}
