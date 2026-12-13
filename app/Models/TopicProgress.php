<?php

declare(strict_types=1);

namespace App\Models;

use App\Data\TopicSchedule;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

/**
 * How I am doing on one topic of one level (spec 9.2): right and wrong reviews, average score and spaced repetition.
 *
 * @property int $id
 * @property string $track
 * @property string $level
 * @property string $domain
 * @property string $topic
 * @property int $correct_count
 * @property int $wrong_count
 * @property float $average_score
 * @property CarbonInterface|null $last_trained_at
 * @property CarbonInterface|null $next_review_at
 * @property int $review_step
 * @property bool $mastered
 */
#[Table('topic_progress')]
#[Fillable([
    'track', 'level', 'domain', 'topic', 'correct_count', 'wrong_count', 'average_score', 'last_trained_at', 'next_review_at', 'review_step', 'mastered',
])]
class TopicProgress extends Model
{
    protected $attributes = [
        'correct_count' => 0,
        'wrong_count' => 0,
        'average_score' => 0,
        'review_step' => 0,
        'mastered' => false,
    ];

    protected function casts(): array
    {
        return [
            'correct_count' => 'integer',
            'wrong_count' => 'integer',
            'average_score' => 'float',
            'last_trained_at' => 'datetime',
            'next_review_at' => 'datetime',
            'review_step' => 'integer',
            'mastered' => 'boolean',
        ];
    }

    public function schedule(): TopicSchedule
    {
        return new TopicSchedule($this->mastered, $this->review_step, $this->next_review_at?->toImmutable());
    }

    public function applySchedule(TopicSchedule $schedule): void
    {
        $this->mastered = $schedule->mastered;
        $this->review_step = $schedule->reviewStep;
        $this->next_review_at = $schedule->nextReviewAt;
    }

    public function reviewCount(): int
    {
        return $this->correct_count + $this->wrong_count;
    }
}
