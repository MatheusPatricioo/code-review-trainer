<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * A pull request applied to the training codebase (spec 9.2).
 *
 * @property int $id
 * @property int $pull_request_id
 * @property list<string> $files
 * @property Carbon $applied_at
 */
#[Fillable(['pull_request_id', 'files', 'applied_at'])]
class CodebaseChange extends Model
{
    protected function casts(): array
    {
        return [
            'files' => 'array',
            'applied_at' => 'datetime',
        ];
    }
}
