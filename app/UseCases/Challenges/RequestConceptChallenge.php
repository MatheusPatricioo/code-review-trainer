<?php

declare(strict_types=1);

namespace App\UseCases\Challenges;

use App\Contracts\TopicSelector;
use App\Enums\ChallengeType;
use App\Enums\Level;
use App\Jobs\GenerateConceptChallengeJob;
use App\Models\ConceptChallenge;
use App\Repositories\ConceptChallengeRepository;

/**
 * The next challenge of a type for my level: a ready one I have not answered, or null while a new one is generated.
 */
final class RequestConceptChallenge
{
    public function __construct(
        private readonly ConceptChallengeRepository $challenges,
        private readonly TopicSelector $topicSelector,
    ) {}

    /**
     * @param  list<string>  $domains  focus domains; empty means every domain of the track
     */
    public function execute(Level $level, ChallengeType $type, int $difficulty, array $domains = []): ?ConceptChallenge
    {
        $challenge = $this->challenges->nextReady($level, $type, $difficulty);

        if ($challenge !== null || $this->challenges->isWaitingForGeneration($level, $type)) {
            return $challenge;
        }

        GenerateConceptChallengeJob::dispatch($level, $type, $difficulty, $this->topicSelector->select($level->track(), $level, $domains));

        return null;
    }
}
