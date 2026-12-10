<?php

declare(strict_types=1);

namespace App\UseCases\Maintenance;

use App\Repositories\ConceptChallengeRepository;
use App\Repositories\ExerciseRepository;
use App\Repositories\PullRequestRepository;
use App\Repositories\ReadingExerciseRepository;
use Illuminate\Support\Carbon;

/**
 * Content the validator rejected is kept a while (its reason helps to adjust the prompts) and then deleted, so it
 * does not pile up. Anything I already answered stays.
 */
final class PruneRejectedContent
{
    public function __construct(
        private readonly PullRequestRepository $pullRequests,
        private readonly ReadingExerciseRepository $readingExercises,
        private readonly ExerciseRepository $exercises,
        private readonly ConceptChallengeRepository $challenges,
    ) {}

    /**
     * @return array<string, int> deleted rows by kind
     */
    public function execute(int $olderThanDays): array
    {
        $cutoff = Carbon::now()->subDays($olderThanDays);

        return [
            'pull requests' => $this->pullRequests->deleteRejectedBefore($cutoff),
            'reading exercises' => $this->readingExercises->deleteRejectedBefore($cutoff),
            'lesson exercises' => $this->exercises->deleteRejectedBefore($cutoff),
            'concept challenges' => $this->challenges->deleteRejectedBefore($cutoff),
        ];
    }
}
