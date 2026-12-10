<?php

declare(strict_types=1);

namespace App\UseCases\Reviews;

use App\Data\ChecklistItem;
use App\Enums\Track;
use App\Models\PullRequest;
use App\Repositories\LevelExamRepository;
use App\Repositories\ReviewRepository;
use App\Services\Reviews\ReviewChecklist;

/**
 * The review checklist of a pull request page (feature 13). Only on the main track, whose items these are, and
 * never in a level exam, which measures what I do without help.
 */
final class BuildReviewChecklist
{
    public function __construct(
        private readonly ReviewChecklist $checklist,
        private readonly ReviewRepository $reviews,
        private readonly LevelExamRepository $exams,
    ) {}

    /**
     * @return list<ChecklistItem>
     */
    public function execute(PullRequest $pullRequest): array
    {
        if ($pullRequest->track !== Track::Main || in_array($pullRequest->id, $this->exams->reservedPullRequestIds(), true)) {
            return [];
        }

        return $this->checklist->for($pullRequest->level, $this->reviews->domainOutcomes(Track::Main));
    }
}
