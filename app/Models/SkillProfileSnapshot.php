<?php

declare(strict_types=1);

namespace App\Models;

use App\Data\SkillProfile;
use App\Enums\SnapshotOrigin;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * A picture of the skill profile (spec 9.2).
 *
 * @property int $id
 * @property SnapshotOrigin $origin
 * @property array<string, int|null> $values
 * @property Carbon $created_at
 */
#[Fillable(['origin', 'values'])]
class SkillProfileSnapshot extends Model
{
    protected function casts(): array
    {
        return [
            'origin' => SnapshotOrigin::class,
            'values' => 'array',
        ];
    }

    public function profile(): SkillProfile
    {
        return SkillProfile::fromArray($this->values);
    }
}
