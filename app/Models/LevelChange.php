<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\DemotionReason;
use App\Enums\Level;
use App\Enums\LevelChangeReason;
use App\Enums\Track;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * A level change (spec 9.2). The summary is kept as it was at the moment of the change.
 *
 * @property int $id
 * @property Track $track
 * @property Level $from_level
 * @property Level $to_level
 * @property LevelChangeReason $reason
 * @property DemotionReason|null $demotion_reason
 * @property int|null $review_id
 * @property int|null $level_exam_attempt_id
 * @property array<string, mixed> $summary
 * @property Carbon $created_at
 */
#[Fillable(['track', 'from_level', 'to_level', 'reason', 'demotion_reason', 'review_id', 'level_exam_attempt_id', 'summary'])]
class LevelChange extends Model
{
    protected function casts(): array
    {
        return [
            'track' => Track::class,
            'from_level' => Level::class,
            'to_level' => Level::class,
            'reason' => LevelChangeReason::class,
            'demotion_reason' => DemotionReason::class,
            'summary' => 'array',
        ];
    }
}
