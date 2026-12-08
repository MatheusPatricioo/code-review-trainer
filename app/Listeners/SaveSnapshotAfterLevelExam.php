<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Enums\SnapshotOrigin;
use App\Events\LevelExamConcluded;
use App\Events\ReadingExamConcluded;
use App\UseCases\Profile\SaveSkillProfileSnapshot;

/**
 * A level exam (of pull requests or of reading) was graded: a level exam snapshot is saved (spec, section 8.6).
 */
final class SaveSnapshotAfterLevelExam
{
    public function __construct(private readonly SaveSkillProfileSnapshot $saveSnapshot) {}

    public function handle(LevelExamConcluded|ReadingExamConcluded $event): void
    {
        $this->saveSnapshot->execute(SnapshotOrigin::LevelExam);
    }
}
