<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Data\DeepDiveJudgement;
use App\Enums\ReviewStatus;
use App\Models\DeepDive;
use App\Models\FollowUpQuestion;
use App\Models\Review;
use Illuminate\Support\Facades\DB;

final class DeepDiveRepository
{
    public function create(Review $review, string $text): DeepDive
    {
        return DB::transaction(function () use ($review, $text): DeepDive {
            $deepDive = DeepDive::query()->create(['review_id' => $review->id, 'text' => $text]);
            $review->update(['status' => ReviewStatus::AwaitingFollowUp]);

            return $deepDive;
        });
    }

    public function addQuestion(DeepDive $deepDive, string $question, string $askedBy): FollowUpQuestion
    {
        $position = $deepDive->followUpQuestions()->count() + 1;
        $deepDive->update(['follow_up_error' => null]);

        return $deepDive->followUpQuestions()->create(['position' => $position, 'question' => $question, 'asked_by' => $askedBy]);
    }

    public function markQuestionFailed(DeepDive $deepDive, string $error): void
    {
        $deepDive->update(['follow_up_error' => $error]);
    }

    public function clearQuestionError(DeepDive $deepDive): void
    {
        $deepDive->update(['follow_up_error' => null]);
    }

    public function saveAnswer(FollowUpQuestion $question, string $answer): void
    {
        $question->update(['answer' => $answer, 'answered_at' => now()]);
    }

    public function saveEvaluation(DeepDive $deepDive, DeepDiveJudgement $judgement, float $depthScore, string $evaluatedBy): void
    {
        DB::transaction(function () use ($deepDive, $judgement, $depthScore, $evaluatedBy): void {
            $deepDive->update([
                'depth_score' => $depthScore,
                'feedback' => $judgement->feedback,
                'concepts_covered' => $judgement->conceptsCovered,
                'technical_accuracy' => $judgement->technicalAccuracy,
                'trade_offs' => $judgement->tradeOffs,
                'evaluated_by' => $evaluatedBy,
            ]);

            foreach ($deepDive->followUpQuestions as $index => $question) {
                $question->update(['score' => $judgement->followUpScores[$index] ?? null, 'feedback' => $judgement->followUpFeedback[$index] ?? null]);
            }

            $deepDive->review->update(['depth_score' => $depthScore]);
        });
    }
}
