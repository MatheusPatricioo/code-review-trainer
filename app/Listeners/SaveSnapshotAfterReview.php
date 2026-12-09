<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Enums\SnapshotOrigin;
use App\Events\ConceptAnswerEvaluated;
use App\Events\ReviewEvaluated;
use App\UseCases\Profile\SaveSkillProfileSnapshot;

/**
 * A review or a concept answer got its score: the skill profile changed, so a snapshot is saved (spec, section 8.6).
 */
final class SaveSnapshotAfterReview
{
    public function __construct(private readonly SaveSkillProfileSnapshot $saveSnapshot) {}

    public function handle(ReviewEvaluated|ConceptAnswerEvaluated $event): void
    {
        $this->saveSnapshot->execute(SnapshotOrigin::Regular);
    }
}
