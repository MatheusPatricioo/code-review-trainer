<?php

declare(strict_types=1);

namespace App\Data;

use App\Enums\SkillArea;

/**
 * What shows when I click a point of the radar (spec, section 8.6): the topics of the area and my common mistakes in it.
 */
final readonly class SkillAreaDetails
{
    /**
     * @param  list<TopicStanding>  $trainedTopics  topics I already reviewed, weakest first
     * @param  list<string>  $untrainedTopics  topics of the area I have not reviewed yet
     * @param  list<array{topic: string|null, mistake: string}>  $commonMistakes  from "My mistakes", latest first
     */
    public function __construct(
        public SkillArea $area,
        public ?int $value,
        public array $trainedTopics,
        public array $untrainedTopics,
        public array $commonMistakes,
    ) {}

    public function canTrain(): bool
    {
        return $this->area->domains() !== [];
    }
}
