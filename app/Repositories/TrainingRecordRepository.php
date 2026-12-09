<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Data\DashboardFilter;
use App\Data\ReviewRecord;
use App\Enums\Level;
use App\Enums\Track;
use Carbon\CarbonImmutable;

/**
 * The evaluated results of a level that count for the level rules (promotion, demotion and exam unlock): pull request
 * reviews outside exams and, in the AI track, concept challenge answers, oldest first.
 */
final class TrainingRecordRepository
{
    public function __construct(
        private readonly ReviewRepository $reviews,
        private readonly ConceptChallengeRepository $challenges,
    ) {}

    /**
     * @return list<ReviewRecord>
     */
    public function ofLevel(Track $track, Level $level, ?CarbonImmutable $since): array
    {
        $records = [
            ...$this->reviews->evaluatedRecords(new DashboardFilter($track, $level), $since, withExamReviews: false),
            ...$this->challenges->evaluatedRecords($level, $since),
        ];

        usort($records, fn (ReviewRecord $first, ReviewRecord $second): int => $first->evaluatedAt <=> $second->evaluatedAt);

        return $records;
    }
}
