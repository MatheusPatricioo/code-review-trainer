<?php

declare(strict_types=1);

namespace App\Data;

use App\Enums\TrainingFormat;
use App\Models\ConceptChallenge;
use App\Models\PullRequest;

/**
 * The next training item of the drawn format, or none yet while one is generated (the caller waits for that format).
 */
final readonly class NextTrainingItem
{
    public function __construct(
        public TrainingFormat $format,
        public ?PullRequest $pullRequest = null,
        public ?ConceptChallenge $challenge = null,
    ) {}

    public function isReady(): bool
    {
        return $this->pullRequest !== null || $this->challenge !== null;
    }
}
