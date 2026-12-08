<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Level;
use App\Enums\QuestionFormat;
use App\Enums\QuestionOrigin;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A placement question (spec 9.2). The answer key stays hidden until the round is evaluated.
 *
 * @property int $id
 * @property int $placement_test_id
 * @property int $round
 * @property int $position
 * @property Level $level
 * @property string $domain
 * @property QuestionOrigin $origin
 * @property QuestionFormat $format
 * @property string $statement
 * @property string|null $code
 * @property string $answer_key
 * @property string|null $answer
 * @property bool|null $is_correct
 * @property string|null $feedback
 * @property string|null $evaluated_by
 * @property-read PlacementTest $placementTest
 */
#[Fillable([
    'placement_test_id', 'round', 'position', 'level', 'domain', 'origin', 'format', 'statement', 'code', 'answer_key',
    'answer', 'is_correct', 'feedback', 'evaluated_by',
])]
class PlacementQuestion extends Model
{
    protected $hidden = ['answer_key'];

    protected function casts(): array
    {
        return [
            'level' => Level::class,
            'origin' => QuestionOrigin::class,
            'format' => QuestionFormat::class,
            'is_correct' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<PlacementTest, $this>
     */
    public function placementTest(): BelongsTo
    {
        return $this->belongsTo(PlacementTest::class);
    }
}
