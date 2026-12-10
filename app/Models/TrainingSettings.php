<?php

declare(strict_types=1);

namespace App\Models;

use App\Data\DifficultyState;
use App\Enums\DemotionReason;
use App\Enums\Level;
use App\Enums\Track;
use App\Enums\TrainingMode;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * The training settings (spec 9.2), a single record for personal use.
 *
 * @property int $id
 * @property Track $track
 * @property TrainingMode $mode
 * @property array<string, string> $levels
 * @property int $difficulty
 * @property int $difficulty_streak
 * @property list<string> $focus_domains
 * @property Carbon|null $level_started_at
 * @property DemotionReason|null $demotion_watch_reason
 * @property int $demotion_watch_reviews
 * @property array<string, array<string, mixed>> $track_states saved progress of the inactive tracks
 * @property bool $git_enabled
 * @property string|null $git_provider null: the provider of .env
 * @property string|null $git_repository null: the repository of .env
 */
#[Fillable(['track', 'mode', 'levels', 'difficulty', 'difficulty_streak', 'focus_domains', 'level_started_at', 'demotion_watch_reason', 'demotion_watch_reviews', 'track_states', 'git_enabled', 'git_provider', 'git_repository'])]
class TrainingSettings extends Model
{
    protected function casts(): array
    {
        return [
            'track' => Track::class,
            'mode' => TrainingMode::class,
            'levels' => 'array',
            'difficulty' => 'integer',
            'difficulty_streak' => 'integer',
            'focus_domains' => 'array',
            'level_started_at' => 'datetime',
            'demotion_watch_reason' => DemotionReason::class,
            'demotion_watch_reviews' => 'integer',
            'track_states' => 'array',
            'git_enabled' => 'boolean',
        ];
    }

    /**
     * The level of the active track.
     */
    public function currentLevel(): Level
    {
        return $this->levelOf($this->track);
    }

    /**
     * The level of any track, active or not.
     */
    public function levelOf(Track $track): Level
    {
        $level = $this->levels[$track->value] ?? null;

        return $level === null ? $track->startingLevel() : Level::from($level);
    }

    public function difficultyState(): DifficultyState
    {
        return new DifficultyState($this->difficulty, $this->difficulty_streak);
    }

    public function isRecommended(): bool
    {
        return $this->mode === TrainingMode::Recommended;
    }
}
