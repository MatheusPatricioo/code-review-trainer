<?php

declare(strict_types=1);

namespace App\Services\PullRequests;

use App\Data\SkillProfile;
use App\Enums\SkillArea;
use Closure;

/**
 * Deliberate practice (feature 13): draws a radar area to favor in the next pull request, with a weight of
 * 100 minus its score, so the weakest area comes up most without the others disappearing.
 */
final class WeakAreaDraw
{
    /** @var Closure(): float */
    private readonly Closure $randomFraction;

    /**
     * @param  int  $unknownAreaScore  the score of an area without any result yet (config/progress.php)
     * @param  (Closure(): float)|null  $randomFraction  A number from 0 (inclusive) to 1 (exclusive); tests fix it.
     */
    public function __construct(
        private readonly int $unknownAreaScore,
        ?Closure $randomFraction = null,
    ) {
        $this->randomFraction = $randomFraction ?? fn (): float => random_int(0, PHP_INT_MAX - 1) / PHP_INT_MAX;
    }

    /**
     * Only the areas with an allowed domain enter the draw (interleaving and focus already decided those).
     *
     * @param  list<string>  $allowedDomains
     * @return list<string> the allowed domains of the drawn area, or every allowed domain when nothing weighs
     */
    public function draw(array $allowedDomains, SkillProfile $profile): array
    {
        $weights = [];

        foreach (SkillArea::cases() as $area) {
            if (array_intersect($area->domains(), $allowedDomains) !== []) {
                $weights[$area->value] = 100 - ($profile->valueOf($area) ?? $this->unknownAreaScore);
            }
        }

        $point = ($this->randomFraction)() * array_sum($weights);

        foreach ($weights as $area => $weight) {
            $point -= $weight;

            if ($point < 0) {
                return array_values(array_intersect($allowedDomains, SkillArea::from($area)->domains()));
            }
        }

        return $allowedDomains;
    }
}
