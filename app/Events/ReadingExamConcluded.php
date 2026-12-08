<?php

declare(strict_types=1);

namespace App\Events;

use App\Models\ReadingExamAttempt;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * The reading level exam was graded (passed or failed). Feature 8 (profile) listens to it.
 */
final class ReadingExamConcluded
{
    use Dispatchable;

    public function __construct(public readonly ReadingExamAttempt $attempt) {}
}
