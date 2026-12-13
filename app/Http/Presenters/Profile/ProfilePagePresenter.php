<?php

declare(strict_types=1);

namespace App\Http\Presenters\Profile;

use App\Data\CalibrationRow;
use App\Data\LevelActivity;
use App\Data\ProfilePage;
use App\Data\SkillAreaDetails;
use App\Data\TopicStanding;
use App\Enums\SkillArea;

/**
 * The props of the skill profile page (screen 10): the radar with its comparison layer, the highlights, the areas with
 * their topics and mistakes, and the counters. My name, title and XP bar come from the shared "player".
 */
final class ProfilePagePresenter
{
    /**
     * @return array<string, mixed>
     */
    public function present(ProfilePage $page, ?string $layer, ?string $date): array
    {
        return [
            'radar' => array_map(fn (SkillAreaDetails $details): array => [
                'area' => $details->area->value,
                'label' => $details->area->label(),
                'current' => $page->current->valueOf($details->area) ?? 0,
                'overlay' => $page->overlay === null ? null : ($page->overlay->valueOf($details->area) ?? 0),
            ], $page->areas),
            'overlayLabel' => $page->overlayLabel,
            'layer' => $layer,
            'date' => $date,
            'layerMissing' => $layer !== null && $page->overlay === null,
            'hasPlacement' => $page->hasPlacement,
            'highlights' => ! $page->current->hasAnyValue() ? null : [
                'strongest' => $this->areaWithValue($page, $page->current->strongest()),
                'weakest' => $this->areaWithValue($page, $page->current->weakest()),
                'mostImproved' => $page->mostImproved === null ? null : "{$page->mostImproved['area']->label()} (+{$page->mostImproved['gain']})",
            ],
            'areas' => array_map($this->area(...), $page->areas),
            'activities' => array_map(fn (LevelActivity $activity): array => [
                'level' => $activity->level->label(),
                'reviews' => $activity->reviews,
                'passedReviews' => $activity->passedReviews,
                'approvalRate' => $activity->approvalRate() === null ? '—' : round($activity->approvalRate() * 100).'%',
                'levelExams' => $activity->levelExams,
                'passedLevelExams' => $activity->passedLevelExams,
                'solvedExercises' => $activity->solvedExercises,
                'masteredTopics' => $activity->masteredTopics,
                'realBugsFound' => $activity->realBugsFound,
                'authorPullRequests' => $activity->authorPullRequests,
            ], $page->activities),
            'calibration' => array_map(fn (CalibrationRow $row): array => [
                'confidence' => $row->confidence->label(),
                'reviewCount' => $row->reviewCount,
                'correctRate' => $row->correctRate,
            ], $page->calibration),
            'urls' => ['show' => route('profile.show'), 'edit' => route('profile.edit')],
        ];
    }

    private function areaWithValue(ProfilePage $page, ?SkillArea $area): ?string
    {
        return $area === null ? null : "{$area->label()} ({$page->current->valueOf($area)})";
    }

    /**
     * @return array<string, mixed>
     */
    private function area(SkillAreaDetails $details): array
    {
        return [
            'area' => $details->area->value,
            'label' => $details->area->label(),
            'value' => $details->value,
            'trainedTopics' => array_map(fn (TopicStanding $standing): array => [
                'topic' => $standing->topic,
                'averageScore' => number_format($standing->averageScore, 1, ',', ''),
                'correct' => $standing->correctCount,
                'wrong' => $standing->wrongCount,
            ], $details->trainedTopics),
            'untrainedTopics' => $details->untrainedTopics,
            'commonMistakes' => array_map(fn (array $mistake): array => ['topic' => $mistake['topic'], 'mistake' => $mistake['mistake']], $details->commonMistakes),
            'trainUrl' => $details->canTrain() ? route('profile.areas.train', $details->area) : null,
        ];
    }
}
