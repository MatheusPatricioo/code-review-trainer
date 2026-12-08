<?php

declare(strict_types=1);

namespace App\Services\Teaching;

use App\Data\AnswerKeyIssue;
use App\Enums\CommentResult;
use App\Models\Review;
use App\Models\ReviewComment;

/**
 * Writes, for a prompt, everything about one evaluated review: the pull request, the answer key,
 * what I did and what the evaluation decided. The "what I missed" part is decided here, in PHP.
 */
final class ReviewMistakeDescriber
{
    public function describe(Review $review): string
    {
        $pullRequest = $review->pullRequest;
        $answerKey = $pullRequest->answerKey();
        $comments = $review->comments;

        $sections = [
            "Pull request ({$pullRequest->domain} / {$pullRequest->topic}, level {$pullRequest->level->value}, difficulty {$pullRequest->difficulty}): {$pullRequest->title}",
            $pullRequest->description,
            "Diff:\n{$pullRequest->diff}",
            "Answer key issues:\n".$this->listOrNone(array_map(
                fn (AnswerKeyIssue $issue): string => $this->describeIssue($issue, $comments->all()),
                $answerKey->issues,
            )),
            "Intended code that looks wrong but is right (distractors):\n".$this->listOrNone(array_map(
                fn ($distractor): string => "{$distractor->file} line {$distractor->lines->label()}: {$distractor->whyItIsCorrect}",
                $answerKey->distractors,
            )),
            "Trainee's action: {$review->action->value}. What happened because of it: {$review->consequence}",
            "Trainee's comments:\n".$this->listOrNone($comments->map(fn (ReviewComment $comment): string => $this->describeComment($comment))->all()),
        ];

        if ($review->general_comment !== null && $review->general_comment !== '') {
            $sections[] = "Trainee's general comment: {$review->general_comment}";
        }

        $conceptQuestion = $review->conceptQuestion;

        if ($conceptQuestion !== null) {
            $sections[] = "Concept question: {$conceptQuestion->question}\nTrainee's answer: ".($conceptQuestion->answer ?? '(none)')
                .($conceptQuestion->score === null ? '' : " (score {$conceptQuestion->score})");
        }

        $sections[] = 'Final score: '.number_format((float) $review->final_score, 1).' / 10 (failed)';

        return implode("\n\n", $sections);
    }

    /**
     * @param  list<ReviewComment>  $comments
     */
    private function describeIssue(AnswerKeyIssue $issue, array $comments): string
    {
        $matching = array_values(array_filter($comments, fn (ReviewComment $comment): bool => $comment->matched_issue_id === $issue->id));

        $outcome = match (true) {
            $matching === [] => 'MISSED',
            $matching[0]->result() === CommentResult::WrongExplanation => 'FOUND WITH A WRONG EXPLANATION',
            default => 'FOUND',
        };

        return "{$outcome}: {$issue->title} ({$issue->severity->value}, {$issue->file} line {$issue->lines->label()}). "
            ."Why: {$issue->explanation} Fix: {$issue->fix}";
    }

    private function describeComment(ReviewComment $comment): string
    {
        $result = $comment->result()?->value ?? 'not_judged';

        return "[{$result}] {$comment->file} line {$comment->lines()->label()}: {$comment->body}";
    }

    /**
     * @param  list<string>  $lines
     */
    private function listOrNone(array $lines): string
    {
        return $lines === [] ? '(none)' : '- '.implode("\n- ", $lines);
    }
}
