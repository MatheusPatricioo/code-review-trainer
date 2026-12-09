<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Theme;
use App\Enums\Track;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * My profile (spec 9.2), a single record for personal use. The title is calculated from the position in the track.
 *
 * @property int $id
 * @property string $display_name
 * @property string|null $avatar_path
 * @property Theme $theme
 * @property array<string, int> $last_seen_title_ranks track => rank of the last title I saw
 */
#[Fillable(['display_name', 'avatar_path', 'theme', 'last_seen_title_ranks'])]
class UserProfile extends Model
{
    protected function casts(): array
    {
        return [
            'theme' => Theme::class,
            'last_seen_title_ranks' => 'array',
        ];
    }

    public function lastSeenTitleRank(Track $track): ?int
    {
        return $this->last_seen_title_ranks[$track->value] ?? null;
    }
}
