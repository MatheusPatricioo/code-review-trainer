<?php

declare(strict_types=1);

namespace App\Events;

use App\Models\LevelExamAttempt;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * A level exam of pull requests was graded (passed or failed). Feature 8 (profile and XP) listens to it.
 */
final class LevelExamConcluded
{
    use Dispatchable;

    public function __construct(public readonly LevelExamAttempt $attempt) {}
}
