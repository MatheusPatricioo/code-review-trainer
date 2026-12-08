<?php

declare(strict_types=1);

namespace App\Data;

/**
 * The independent validator's opinion on the reference description of an explanation exercise.
 */
final readonly class DescriptionVerdict
{
    public function __construct(
        public bool $descriptionIsAccurate,
        public bool $nameMatchesBehavior,
        public string $problems,
        // "provider/model" of the validator.
        public string $checkedBy,
    ) {}
}
