<?php

declare(strict_types=1);

namespace App\Events;

use App\Models\Lesson;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * I passed a lesson's final pull request: the topic is mastered. Feature 6 (progress) listens to it.
 */
final class LessonMastered
{
    use Dispatchable;

    public function __construct(public readonly Lesson $lesson) {}
}
