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
     * The track whose results feed this area: the AI area takes the whole AI track.
     */
    public function track(): Track
    {
        return $this === self::Ai ? Track::Ai : Track::Main;
    }

    /**
     * @return list<string>
     */
    public function domains(): array
    {
        return $this === self::Ai ? Track::Ai->domains() : array_values(config("profile.areas.{$this->value}.domains", []));
    }
}
