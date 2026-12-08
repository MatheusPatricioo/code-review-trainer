<?php

declare(strict_types=1);

namespace App\Data;

use App\Enums\DeclaredLevel;

/**
 * The technical list taken from the resume (spec, section 4.4): technologies with years, declared level and kind of work.
 * Nothing else: no name, contact, company or date. Only this list ever reaches the API.
 */
final readonly class TechnicalProfile
{
    /**
     * @param  list<TechnologyExperience>  $technologies
     * @param  list<string>  $roles  kind of work, e.g. back-end, infra, AI
     */
    public function __construct(
        public array $technologies,
        public ?DeclaredLevel $declaredLevel,
        public array $roles,
    ) {}

    /**
     * @param  array<string, mixed>  $stored
     */
    public static function fromArray(array $stored): self
    {
        $declaredLevel = $stored['declared_level'] ?? null;

        return new self(
            array_values(array_map(
                fn (array $technology): TechnologyExperience => new TechnologyExperience(
                    trim((string) $technology['name']),
                    isset($technology['years']) && $technology['years'] !== '' ? (float) $technology['years'] : null,
                ),
                $stored['technologies'] ?? [],
            )),
            $declaredLevel === null || $declaredLevel === '' ? null : DeclaredLevel::from((string) $declaredLevel),
            array_values(array_filter(array_map(fn (mixed $role): string => trim((string) $role), $stored['roles'] ?? []))),
        );
    }

    /**
     * @return array{technologies: list<array{name: string, years: float|null}>, declared_level: string|null, roles: list<string>}
     */
    public function toArray(): array
    {
        return [
            'technologies' => array_map(fn (TechnologyExperience $technology): array => $technology->toArray(), $this->technologies),
            'declared_level' => $this->declaredLevel?->value,
            'roles' => $this->roles,
        ];
    }
}
