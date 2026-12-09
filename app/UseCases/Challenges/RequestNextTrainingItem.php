<?php

declare(strict_types=1);

namespace App\UseCases\Challenges;

use App\Data\NextTrainingItem;
use App\Enums\TrainingFormat;
use App\Repositories\TrainingSettingsRepository;
use App\Services\Challenges\TrainingFormatDraw;
use App\UseCases\PullRequests\RequestPullRequestForTraining;

/**
 * "Next": draws the format for my level (always a pull request in the main track; concept, scenario or pull request in
 * the AI track) and gives a ready item of that format, or starts generating one.
 */
final class RequestNextTrainingItem
{
    public function __construct(
        private readonly TrainingSettingsRepository $settings,
        private readonly TrainingFormatDraw $formatDraw,
        private readonly RequestPullRequestForTraining $requestPullRequest,
        private readonly RequestConceptChallenge $requestChallenge,
    ) {}

    /**
     * @param  TrainingFormat|null  $format  the format already drawn, while I wait for it
     */
    public function execute(?TrainingFormat $format = null): NextTrainingItem
    {
        $settings = $this->settings->current();
        $level = $settings->currentLevel();
        $format ??= $this->formatDraw->for($level);
        $challengeType = $format->challengeType();

        if ($challengeType === null) {
            return new NextTrainingItem($format, pullRequest: $this->requestPullRequest->execute());
        }

        return new NextTrainingItem(
            $format,
            challenge: $this->requestChallenge->execute($level, $challengeType, $settings->difficulty, $settings->focus_domains),
        );
    }
}
