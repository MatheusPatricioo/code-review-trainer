<?php

declare(strict_types=1);

namespace App\Models;

use App\Data\DifficultyState;
use App\Enums\Level;
use App\Enums\Track;
use App\Enums\TrainingMode;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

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
 */
#[Fillable(['track', 'mode', 'levels', 'difficulty', 'difficulty_streak', 'focus_domains'])]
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
        ];
    }

    /**
     * The level of the active track.
     */
    public function currentLevel(): Level
    {
        return Level::from($this->levels[$this->track->value] ?? (string) config('training.defaults.level'));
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
