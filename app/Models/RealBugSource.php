<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * A public bug fix whose pattern is recreated in the training codebase (spec 9.2).
 *
 * @property int $id
 * @property string $url
 * @property string $project
 * @property string $license
 * @property string $content
 * @property string $pattern_summary
 * @property string $domain
 * @property string $topic
 * @property int $times_used
 */
#[Fillable(['url', 'project', 'license', 'content', 'pattern_summary', 'domain', 'topic', 'times_used'])]
class RealBugSource extends Model
{
    protected function casts(): array
    {
        return ['times_used' => 'integer'];
    }
}
