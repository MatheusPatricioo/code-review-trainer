<?php

declare(strict_types=1);

namespace App\Services\Placement;

use App\Data\TechnicalProfile;
use App\Data\TechnologyExperience;

/**
 * The AI track placement only looks at the AI experience of the technical list (spec, section 4.4): technologies whose
 * name has one of the keywords of config/tracks/ai.php as a whole word.
 */
final class AiTechnologyFilter
{
    /**
     * @param  list<string>  $keywords
     */
    public function __construct(private readonly array $keywords) {}

    public function keepAiTechnologies(TechnicalProfile $profile): TechnicalProfile
    {
        return new TechnicalProfile(
            array_values(array_filter($profile->technologies, fn (TechnologyExperience $technology): bool => $this->isAboutAi($technology->name))),
            $profile->declaredLevel,
            $profile->roles,
        );
    }

    public function hasAiExperience(TechnicalProfile $profile): bool
    {
        return $this->keepAiTechnologies($profile)->technologies !== [];
    }

    private function isAboutAi(string $name): bool
    {
        foreach ($this->keywords as $keyword) {
            if (preg_match('/\b'.preg_quote($keyword, '/').'\b/iu', $name) === 1) {
                return true;
            }
        }

        return false;
    }
}
