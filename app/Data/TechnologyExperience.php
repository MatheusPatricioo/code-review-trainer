<?php

declare(strict_types=1);

namespace App\Data;

/**
 * One technology of the technical list and how many years I worked with it (null when the resume does not say).
 */
final readonly class TechnologyExperience
{
    public function __construct(
        public string $name,
        public ?float $years,
    ) {}

    /**
     * @return array{name: string, years: float|null}
     */
    public function toArray(): array
    {
        return ['name' => $this->name, 'years' => $this->years];
    }
}
