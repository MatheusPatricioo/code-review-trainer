<?php

declare(strict_types=1);

namespace App\Data;

use App\Enums\ChallengeType;
use App\Enums\Level;

/**
 * A concept challenge as the generator wrote it, before the independent validator checks it.
 */
final readonly class GeneratedConceptChallenge
{
    public function __construct(
        public Level $level,
        public string $domain,
        public string $topic,
        public ChallengeType $type,
        public int $difficulty,
        public string $statement,
        public ConceptAnswerKey $answerKey,
        public string $generatedBy,
    ) {}
}
