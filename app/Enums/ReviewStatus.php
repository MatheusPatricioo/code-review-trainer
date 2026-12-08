<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Submitted review → concept question answered → (dev_3 only: deep dive → follow-up questions) → evaluated in a job.
 */
enum ReviewStatus: string
{
    /**
     * Where a review goes once the concept question is out of the way: dev_3 pull requests ask for the deep dive first.
     */
    public static function afterConceptQuestion(Level $level): self
    {
        return $level->expectsDeepDive() ? self::AwaitingDeepDive : self::Evaluating;
    }

    case AwaitingConceptAnswer = 'awaiting_concept_answer';
    case AwaitingDeepDive = 'awaiting_deep_dive';
    case AwaitingFollowUp = 'awaiting_follow_up';
    case Evaluating = 'evaluating';
    case Evaluated = 'evaluated';
    case EvaluationFailed = 'evaluation_failed';
}
