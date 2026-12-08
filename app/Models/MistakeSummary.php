<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * The short summary of what I got wrong (spec, section 7, item 2), shown before the exercises and kept for "Meus erros".
 *
 * @property int $id
 * @property int|null $lesson_id
 * @property int|null $round
 * @property string|null $domain
 * @property string|null $topic
 * @property list<string> $what_went_wrong
 * @property string $why_it_matters
 * @property list<string> $what_to_know
 * @property list<string> $how_to_recognize
 * @property list<string>|null $exercise_plan
 * @property bool $misread_code
 * @property bool $overcome
 * @property bool $consolidated
 * @property string $generated_by
 */
#[Fillable([
    'lesson_id', 'round', 'domain', 'topic', 'what_went_wrong', 'why_it_matters', 'what_to_know', 'how_to_recognize',
    'exercise_plan', 'misread_code', 'overcome', 'consolidated', 'generated_by',
])]
class MistakeSummary extends Model
{
    protected $attributes = [
        'misread_code' => false,
        'overcome' => false,
        'consolidated' => false,
    ];

    protected function casts(): array
    {
        return [
            'what_went_wrong' => 'array',
            'what_to_know' => 'array',
            'how_to_recognize' => 'array',
            'exercise_plan' => 'array',
            'misread_code' => 'boolean',
            'overcome' => 'boolean',
            'consolidated' => 'boolean',
            'round' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Lesson, $this>
     */
    public function lesson(): BelongsTo
    {
        return $this->belongsTo(Lesson::class);
    }

    /**
     * @return BelongsToMany<Review, $this>
     */
    public function reviews(): BelongsToMany
    {
        return $this->belongsToMany(Review::class);
    }
}
