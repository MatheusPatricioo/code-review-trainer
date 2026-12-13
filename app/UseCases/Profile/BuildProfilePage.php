<?php

declare(strict_types=1);

namespace App\UseCases\Profile;

use App\Data\ProfilePage;
use App\Data\SkillAreaDetails;
use App\Data\SkillProfile;
use App\Data\TopicStanding;
use App\Enums\Level;
use App\Enums\SkillArea;
use App\Models\MistakeSummary;
use App\Repositories\ActivityRepository;
use App\Repositories\MistakeSummaryRepository;
use App\Repositories\SkillProfileSnapshotRepository;
use App\Repositories\TopicProgressRepository;
use App\Repositories\TrainingSettingsRepository;
use App\Repositories\UserProfileRepository;
use App\Services\Profile\ActivityCountersCalculator;
use App\Services\Profile\CalibrationCalculator;
use Carbon\CarbonImmutable;

/**
 * The profile page (spec, section 8.6): the current radar, an optional overlay layer (placement, one month ago or
 * a chosen date), the highlights, the details of each area and the counters.
 */
final class BuildProfilePage
{
    public const string LAYER_PLACEMENT = 'placement';

    public const string LAYER_MONTH_AGO = 'month';

    public const string LAYER_DATE = 'date';

    private const int MISTAKES_PER_AREA = 5;

    public function __construct(
        private readonly UserProfileRepository $profiles,
        private readonly SaveSkillProfileSnapshot $skillProfile,
        private readonly SkillProfileSnapshotRepository $snapshots,
        private readonly TopicProgressRepository $topicProgress,
        private readonly ActivityRepository $activity,
        private readonly ActivityCountersCalculator $counters,
        private readonly MistakeSummaryRepository $mistakes,
        private readonly TrainingSettingsRepository $settings,
        private readonly CalibrationCalculator $calibration,
    ) {}

    public function execute(?string $layer, ?CarbonImmutable $date): ProfilePage
    {
        $current = $this->skillProfile->current();
        [$overlay, $overlayLabel] = $this->overlay($layer, $date);
        $track = $this->settings->current()->track;

        return new ProfilePage(
            profile: $this->profiles->current(),
            current: $current,
            overlay: $overlay,
            overlayLabel: $overlayLabel,
            mostImproved: $this->mostImproved($current),
            areas: array_map(fn (SkillArea $area): SkillAreaDetails => $this->detailsOf($area, $current), SkillArea::cases()),
            activities: $this->counters->count(
                $track,
                Level::ofTrack($track),
                [...$this->activity->evaluatedReviews(), ...$this->activity->evaluatedConceptAnswers()],
                $this->activity->finishedLevelExams(),
                $this->activity->solvedExercises(),
                $this->activity->masteredTopics(),
                $this->activity->foundRealBugs(),
                $this->activity->authorPullRequests(),
            ),
            hasPlacement: $this->snapshots->latestPlacement() !== null,
            calibration: $this->calibration->calculate($this->activity->confidenceOutcomes()),
        );
    }

    /**
     * @return array{SkillProfile|null, string|null}
     */
    private function overlay(?string $layer, ?CarbonImmutable $date): array
    {
        $snapshot = match ($layer) {
            self::LAYER_PLACEMENT => $this->snapshots->latestPlacement(),
            self::LAYER_MONTH_AGO => $this->snapshots->latestUntil(CarbonImmutable::now()->subMonth()),
            self::LAYER_DATE => $date === null ? null : $this->snapshots->latestUntil($date->endOfDay()),
            default => null,
        };

        if ($snapshot === null) {
            return [null, null];
        }

        $label = match ($layer) {
            self::LAYER_PLACEMENT => 'Nivelamento',
            self::LAYER_MONTH_AGO => 'Um mês atrás',
            default => 'Em '.$snapshot->created_at->format('d/m/Y'),
        };

        return [$snapshot->profile(), $label];
    }

    /**
     * Compared with the latest snapshot at least one improvement period old, or the oldest one when all are newer.
     *
     * @return array{area: SkillArea, gain: int}|null
     */
    private function mostImproved(SkillProfile $current): ?array
    {
        $periodStart = CarbonImmutable::now()->subDays((int) config('profile.skills.improvement_period_days'));
        $earlier = $this->snapshots->latestUntil($periodStart) ?? $this->snapshots->oldest();

        return $earlier === null ? null : $current->mostImprovedSince($earlier->profile());
    }

    private function detailsOf(SkillArea $area, SkillProfile $current): SkillAreaDetails
    {
        $domains = $area->domains();
        $trained = array_values(array_filter(
            $this->topicProgress->standings($area->track()),
            fn (TopicStanding $standing): bool => in_array($standing->domain, $domains, true),
        ));
        usort($trained, fn (TopicStanding $first, TopicStanding $second): int => $first->averageScore <=> $second->averageScore);

        $trainedNames = array_map(fn (TopicStanding $standing): string => $standing->topic, $trained);
        $allTopics = array_merge(...array_map(fn (string $domain): array => config("domains.{$area->track()->value}.{$domain}", []), $domains));

        return new SkillAreaDetails(
            area: $area,
            value: $current->valueOf($area),
            trainedTopics: $trained,
            untrainedTopics: array_values(array_diff($allTopics, $trainedNames)),
            commonMistakes: $this->mistakesOf($domains),
        );
    }

    /**
     * @param  list<string>  $domains
     * @return list<array{topic: string|null, mistake: string}>
     */
    private function mistakesOf(array $domains): array
    {
        return array_map(
            fn (MistakeSummary $summary): array => ['topic' => $summary->topic, 'mistake' => (string) ($summary->what_went_wrong[0] ?? '')],
            $this->mistakes->latestOfDomains($domains, self::MISTAKES_PER_AREA),
        );
    }
}
