<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Events\LessonMastered;
use App\UseCases\Progress\MarkTopicMastered;

final class MasterLessonTopic
{
    public function __construct(private readonly MarkTopicMastered $markTopicMastered) {}

    public function handle(LessonMastered $event): void
    {
        $this->markTopicMastered->execute($event->lesson);
    }
}
