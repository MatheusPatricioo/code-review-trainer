<?php

declare(strict_types=1);

namespace App\Data;

use App\Enums\SkillArea;

/**
 * The value of each radar area, from 0 to 100, or null when the area has no result yet.
 */
final readonly class SkillProfile
{
    /**
     * @param  array<string, int|null>  $values  keyed by SkillArea value, every area present
     */
    public function __construct(public array $values) {}

    /**
     * @param  array<string, mixed>  $stored
     */
    public static function fromArray(array $stored): self
    {
        $values = [];

        foreach (SkillArea::cases() as $area) {
            $value = $stored[$area->value] ?? null;
            $values[$area->value] = $value === null ? null : (int) $value;
        }

        return new self($values);
    }

    /**
     * This profile where it has values, and the base profile in the other areas.
     */
    public function overlaidOn(?self $base): self
    {
        if ($base === null) {
            return $this;
        }

        $values = [];

        foreach ($this->values as $area => $value) {
            $values[$area] = $value ?? $base->values[$area] ?? null;
        }

        return new self($values);
    }

    public function valueOf(SkillArea $area): ?int
    {
        return $this->values[$area->value];
    }

    public function hasAnyValue(): bool
    {
        return array_filter($this->values, fn (?int $value): bool => $value !== null) !== [];
    }

    /**
     * The highest area; on a tie, the first one in the radar order.
     */
    public function strongest(): ?SkillArea
    {
        return $this->pick(fn (int $value, int $best): bool => $value > $best);
    }

    /**
     * The lowest area; on a tie, the first one in the radar order.
     */
    public function weakest(): ?SkillArea
    {
        return $this->pick(fn (int $value, int $best): bool => $value < $best);
    }

    /**
     * The area that grew the most since the earlier profile (only areas with a value in both, and only real growth).
     *
     * @return array{area: SkillArea, gain: int}|null
     */
    public function mostImprovedSince(self $earlier): ?array
    {
        $best = null;

        foreach (SkillArea::cases() as $area) {
            $now = $this->valueOf($area);
            $before = $earlier->valueOf($area);

            if ($now === null || $before === null || $now <= $before) {
                continue;
            }

            if ($best === null || $now - $before > $best['gain']) {
                $best = ['area' => $area, 'gain' => $now - $before];
            }
        }

        return $best;
    }

    /**
     * @param  callable(int, int): bool  $isBetter
     */
    private function pick(callable $isBetter): ?SkillArea
    {
        $bestArea = null;
        $bestValue = 0;

        foreach (SkillArea::cases() as $area) {
            $value = $this->valueOf($area);

            if ($value !== null && ($bestArea === null || $isBetter($value, $bestValue))) {
                $bestArea = $area;
                $bestValue = $value;
            }
        }

        return $bestArea;
    }
}
