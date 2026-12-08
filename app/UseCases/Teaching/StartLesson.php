<?php

declare(strict_types=1);

namespace App\UseCases\Teaching;

use App\Exceptions\LessonNotNeededException;
use App\Models\Lesson;
use App\Models\Review;
use App\Repositories\LessonRepository;

/**
 * "Ir para o Modo Ensino": opens the lesson of a failed review. Starting it again returns the same lesson.
 */
final class StartLesson
{
    public function __construct(
        private readonly LessonRepository $lessons,
        private readonly PrepareLessonRound $prepareRound,
    ) {}

    public function execute(Review $review): Lesson
    {
        if ($review->lesson !== null) {
            return $review->lesson;
        }

        if ($review->passed !== false) {
            throw new LessonNotNeededException("Review {$review->id} was not failed, so it has no lesson.");
        }

        $lesson = $this->lessons->createFor($review);
        $this->prepareRound->execute($lesson);

        return $lesson;
    }
}
