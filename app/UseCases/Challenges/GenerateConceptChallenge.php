<?php

declare(strict_types=1);

namespace App\UseCases\Challenges;

use App\Data\PullRequestTopic;
use App\Enums\ChallengeType;
use App\Enums\Level;
use App\Enums\LlmTask;
use App\Exceptions\InvalidLlmResponseException;
use App\Models\ConceptChallenge;
use App\Repositories\ConceptChallengeRepository;
use App\Services\Llm\LlmModelResolver;

/**
 * One generation attempt of a concept challenge: the generator writes it, it is saved as validating and the independent
 * validator decides whether it becomes ready or rejected. Invalid JSON from the generator throws instead.
 */
final class GenerateConceptChallenge
{
    public function __construct(
        private readonly AskGeneratorForConceptChallenge $askGenerator,
        private readonly CheckConceptChallenge $checkChallenge,
        private readonly LlmModelResolver $modelResolver,
        private readonly ConceptChallengeRepository $challenges,
    ) {}

    public function execute(Level $level, ChallengeType $type, int $difficulty, PullRequestTopic $topic): ConceptChallenge
    {
        $generated = $this->askGenerator->execute($level, $type, $difficulty, $topic);
        $challenge = $this->challenges->create($generated);

        try {
            $verdict = $this->checkChallenge->execute($generated);
        } catch (InvalidLlmResponseException $exception) {
            $validator = $this->modelResolver->resolve(LlmTask::CheckConceptChallenge);
            $this->challenges->markRejected($challenge, "{$validator->provider}/{$validator->model}", "The validator did not answer with a valid verdict: {$exception->getMessage()}");

            return $challenge->refresh();
        }

        if ($verdict->approved) {
            $this->challenges->markReady($challenge, $verdict->validatedBy);
        } else {
            $this->challenges->markRejected($challenge, $verdict->validatedBy, 'The validator did not approve: '.$verdict->problems);
        }

        return $challenge->refresh();
    }
}
