<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Enums\LevelExamStatus;
use App\Enums\XpSource;
use App\Events\LevelExamConcluded;
use App\Services\Profile\XpCalculator;
use App\UseCases\Profile\GrantXp;

/**
 * A passed level exam gives a big bonus on the level of the exam; a failed one takes nothing (spec, section 8.8).
 */
final class GrantLevelExamXp
{
    public function __construct(
        private readonly XpCalculator $calculator,
        private readonly GrantXp $grantXp,
    ) {}

    public function handle(LevelExamConcluded $event): void
    {
        $attempt = $event->attempt;
        $award = $this->calculator->forLevelExam($attempt->status === LevelExamStatus::Passed);

        if ($award === null) {
            return;
        }

        $this->grantXp->execute($attempt->track, $attempt->level, XpSource::LevelExam, $attempt->id, $award);
    }
}
