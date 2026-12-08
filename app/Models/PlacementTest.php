<?php

declare(strict_types=1);

namespace App\Models;

use App\Data\TechnicalProfile;
use App\Enums\DeclaredLevel;
use App\Enums\Level;
use App\Enums\PlacementStatus;
use App\Enums\Track;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A placement (spec 9.2). It keeps the technical list, never the resume.
 *
 * @property int $id
 * @property Track $track
 * @property PlacementStatus $status
 * @property list<array{name: string, years: float|null}>|null $technologies
 * @property DeclaredLevel|null $declared_level
 * @property list<string>|null $roles
 * @property int $current_round
 * @property Level|null $current_level
 * @property int|null $current_round_size
 * @property Level|null $starting_level
 * @property int|null $starting_difficulty
 * @property list<string>|null $strengths
 * @property list<string>|null $weaknesses
 * @property string|null $reason
 * @property string|null $error
 * @property Carbon|null $completed_at
 * @property Carbon $created_at
 * @property-read Collection<int, PlacementQuestion> $questions
 */
#[Fillable([
    'track', 'status', 'technologies', 'declared_level', 'roles', 'current_round', 'current_level', 'current_round_size', 'starting_level', 'starting_difficulty',
    'strengths', 'weaknesses', 'reason', 'error', 'completed_at',
])]
class PlacementTest extends Model
{
    protected function casts(): array
    {
        return [
            'track' => Track::class,
            'status' => PlacementStatus::class,
            'technologies' => 'array',
            'declared_level' => DeclaredLevel::class,
            'roles' => 'array',
            'current_round' => 'integer',
            'current_level' => Level::class,
            'current_round_size' => 'integer',
            'starting_level' => Level::class,
            'starting_difficulty' => 'integer',
            'strengths' => 'array',
            'weaknesses' => 'array',
            'completed_at' => 'datetime',
        ];
    }

    /**
     * @return HasMany<PlacementQuestion, $this>
     */
    public function questions(): HasMany
    {
        return $this->hasMany(PlacementQuestion::class)->orderBy('round')->orderBy('position');
    }

    public function technicalProfile(): TechnicalProfile
    {
        return TechnicalProfile::fromArray([
            'technologies' => $this->technologies ?? [],
            'declared_level' => $this->declared_level?->value,
            'roles' => $this->roles ?? [],
        ]);
    }
}
