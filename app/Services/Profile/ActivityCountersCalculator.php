<?php

declare(strict_types=1);

namespace App\Services\Profile;

use App\Data\ActivityEvent;
use App\Data\LevelActivity;
use App\Enums\Level;
use App\Enums\Track;

/**
 * The counters under the radar (spec, section 8.6), by track and level: reviews done and passed, level exams done and
 * passed, teaching exercises solved and topics mastered. Every level of the track shows, even without activity.
 */
final class ActivityCountersCalculator
{
    /**
     * @param  list<Level>  $levels  the levels of the track, in order
     * @param  list<ActivityEvent>  $reviews
     * @param  list<ActivityEvent>  $levelExams
     * @param  list<ActivityEvent>  $solvedExercises
     * @param  list<ActivityEvent>  $masteredTopics
     * @param  list<ActivityEvent>  $foundRealBugs  reviews of real bug pull requests where I pointed out the bug
     * @param  list<ActivityEvent>  $authorPullRequests  pull requests I opened as the author of an exercise
     * @return list<LevelActivity>
     */
    public function count(Track $track, array $levels, array $reviews, array $levelExams, array $solvedExercises, array $masteredTopics, array $foundRealBugs = [], array $authorPullRequests = []): array
    {
        return array_map(fn (Level $level): LevelActivity => new LevelActivity(
            track: $track,
            level: $level,
            reviews: $this->countOf($reviews, $track, $level),
            passedReviews: $this->countOf($reviews, $track, $level, onlyPassed: true),
            levelExams: $this->countOf($levelExams, $track, $level),
            passedLevelExams: $this->countOf($levelExams, $track, $level, onlyPassed: true),
            solvedExercises: $this->countOf($solvedExercises, $track, $level),
            masteredTopics: $this->countOf($masteredTopics, $track, $level),
            realBugsFound: $this->countOf($foundRealBugs, $track, $level),
            authorPullRequests: $this->countOf($authorPullRequests, $track, $level),
        ), $levels);
    }

    /**
     * @param  list<ActivityEvent>  $events
     */
    private function countOf(array $events, Track $track, Level $level, bool $onlyPassed = false): int
    {
        return count(array_filter(
            $events,
            fn (ActivityEvent $event): bool => $event->track === $track && $event->level === $level && (! $onlyPassed || $event->passed),
        ));
    }
}
