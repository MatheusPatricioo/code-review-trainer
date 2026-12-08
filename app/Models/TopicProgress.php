<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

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
 * @property Carbon|null $last_trained_at
 * @property Carbon|null $next_review_at
 * @property bool $mastered
 */
#[Table('topic_progress')]
#[Fillable([
    'track', 'level', 'domain', 'topic', 'correct_count', 'wrong_count', 'average_score', 'last_trained_at', 'next_review_at', 'mastered',
])]
class TopicProgress extends Model
{
    protected $attributes = [
        'correct_count' => 0,
        'wrong_count' => 0,
        'average_score' => 0,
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
            'mastered' => 'boolean',
        ];
    }

    public function reviewCount(): int
    {
        return $this->correct_count + $this->wrong_count;
    }
}
