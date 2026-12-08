<?php

declare(strict_types=1);

namespace App\Data;

/**
 * What the deep dive evaluator judged (language only): the expected concepts I covered, marks from 0 to 10 and feedback.
 * The depth score is calculated in PHP.
 */
final readonly class DeepDiveJudgement
{
    /**
     * @param  list<string>  $conceptsCovered
     * @param  list<float>  $followUpScores  in question order
     * @param  list<string>  $followUpFeedback  in question order
     */
    public function __construct(
        public array $conceptsCovered,
        public float $technicalAccuracy,
        public float $tradeOffs,
        public array $followUpScores,
        public array $followUpFeedback,
        public string $feedback,
    ) {}
}
