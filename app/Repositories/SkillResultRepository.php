<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Data\SkillResult;
use App\Enums\ConceptAnswerStatus;
use App\Enums\ReadingAttemptStatus;
use App\Enums\ReviewStatus;
use App\Models\ConceptAnswer;
use App\Models\LevelExamItem;
use App\Models\ReadingAttempt;
use App\Models\ReadingExamItem;
use App\Models\Review;
use Carbon\CarbonImmutable;

/**
 * Every result that feeds the skill profile: evaluated reviews and evaluated reading answers.
 */
final class SkillResultRepository
{
    /**
     * @return list<SkillResult>
     */
    public function all(): array
    {
        return [...$this->reviews(), ...$this->readingAnswers(), ...$this->conceptAnswers()];
    }

    /**
     * @return list<SkillResult>
     */
    private function reviews(): array
    {
        $examPullRequestIds = LevelExamItem::query()->whereNotNull('pull_request_id')->pluck('pull_request_id')->all();

        return Review::query()
            ->with('pullRequest')
            ->where('status', ReviewStatus::Evaluated)
            ->whereNotNull('final_score')
            ->whereNotNull('evaluated_at')
            ->get()
            ->map(fn (Review $review): SkillResult => new SkillResult(
                track: $review->pullRequest->track,
                domain: $review->pullRequest->domain,
                score: (float) $review->final_score * 10,
                at: $review->evaluated_at->toImmutable(),
                fromLevelExam: in_array($review->pull_request_id, $examPullRequestIds, true),
            ))
            ->values()
            ->all();
    }

    /**
     * A reading answer counts 100 when right and 0 when wrong; an explanation counts its score × 10.
     *
     * @return list<SkillResult>
     */
    private function readingAnswers(): array
    {
        $examExerciseIds = ReadingExamItem::query()->whereNotNull('reading_exercise_id')->pluck('reading_exercise_id')->all();

        return ReadingAttempt::query()
            ->where('status', ReadingAttemptStatus::Evaluated)
            ->whereNotNull('is_correct')
            ->get()
            ->map(fn (ReadingAttempt $attempt): SkillResult => SkillResult::reading(
                $attempt->score !== null ? $attempt->score * 10 : ($attempt->is_correct ? 100.0 : 0.0),
                CarbonImmutable::parse($attempt->created_at),
                in_array($attempt->reading_exercise_id, $examExerciseIds, true),
            ))
            ->values()
            ->all();
    }

    /**
     * AI track concept answers count their final score × 10 in the AI area.
     *
     * @return list<SkillResult>
     */
    private function conceptAnswers(): array
    {
        return ConceptAnswer::query()
            ->with('challenge')
            ->where('status', ConceptAnswerStatus::Evaluated)
            ->whereNotNull('final_score')
            ->get()
            ->map(fn (ConceptAnswer $answer): SkillResult => new SkillResult(
                track: $answer->challenge->track,
                domain: $answer->challenge->domain,
                score: (float) $answer->final_score * 10,
                at: $answer->evaluated_at->toImmutable(),
                fromLevelExam: false,
            ))
            ->values()
            ->all();
    }
}
