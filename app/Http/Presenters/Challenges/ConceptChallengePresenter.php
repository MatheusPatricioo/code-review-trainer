<?php

declare(strict_types=1);

namespace App\Http\Presenters\Challenges;

use App\Enums\ConceptAnswerStatus;
use App\Enums\XpSource;
use App\Models\ConceptAnswer;
use App\Models\ConceptChallenge;
use App\Repositories\XpTransactionRepository;

/**
 * The props of a concept or scenario challenge. Before I answer: only the statement. After the answer: the "why"
 * question. The key points, the explanation and the expected "why" only go in the result, after the evaluation.
 */
final class ConceptChallengePresenter
{
    public function __construct(private readonly XpTransactionRepository $xpTransactions) {}

    /**
     * @return array<string, mixed>
     */
    public function present(ConceptChallenge $challenge): array
    {
        $answer = $challenge->answer;

        return [
            'challenge' => [
                'id' => $challenge->id,
                'type' => $challenge->type->label(),
                'domain' => $challenge->domain,
                'topic' => $challenge->topic,
                'level' => $challenge->level->label(),
                'difficulty' => $challenge->difficulty,
                'statement' => $challenge->statement,
            ],
            'step' => $this->step($answer),
            'answer' => $answer === null ? null : [
                'answer' => $answer->answer,
                'whyQuestion' => $challenge->answerKey()->whyQuestion,
                'whyAnswer' => $answer->why_answer,
            ],
            'error' => $answer?->status === ConceptAnswerStatus::Failed ? $answer->evaluation_error : null,
            'result' => $answer?->status === ConceptAnswerStatus::Evaluated ? $this->result($challenge, $answer) : null,
            'urls' => [
                'answer' => route('challenges.answer', $challenge),
                'why' => $answer === null ? null : route('concept-answers.why', $answer),
                'evaluateAgain' => $answer === null ? null : route('concept-answers.evaluate-again', $answer),
                'next' => route('training.next'),
            ],
        ];
    }

    private function step(?ConceptAnswer $answer): string
    {
        return match ($answer?->status) {
            null => 'answer',
            ConceptAnswerStatus::AwaitingWhyAnswer => 'why',
            ConceptAnswerStatus::Evaluating => 'evaluating',
            ConceptAnswerStatus::Failed => 'failed',
            ConceptAnswerStatus::Evaluated => 'evaluated',
        };
    }

    /**
     * @return array<string, mixed>
     */
    private function result(ConceptChallenge $challenge, ConceptAnswer $answer): array
    {
        $answerKey = $challenge->answerKey();
        $covered = $answer->covered_key_points ?? [];
        $xpTransaction = $this->xpTransactions->of(XpSource::ConceptAnswer, $answer->id);

        return [
            'finalScore' => $answer->final_score,
            'answerScore' => $answer->answer_score,
            'whyScore' => $answer->why_score,
            'passed' => $answer->passed,
            'keyPoints' => array_map(fn (string $keyPoint, int $index): array => [
                'text' => $keyPoint,
                'covered' => in_array($index, $covered, true),
            ], $answerKey->keyPoints, array_keys($answerKey->keyPoints)),
            'wrongStatements' => $answer->wrong_statements ?? [],
            'explanation' => $answerKey->explanation,
            'whyVerdict' => $answer->why_verdict?->label(),
            'whyExpectedAnswer' => $answerKey->whyExpectedAnswer,
            'feedback' => $answer->feedback,
            'xp' => $xpTransaction === null ? null : [
                'amount' => $xpTransaction->amount,
                'reason' => $xpTransaction->reason->label(),
                'bonus' => $xpTransaction->bonus,
                'balanceAfter' => $xpTransaction->balance_after,
            ],
            'models' => [
                'generatedBy' => $challenge->generated_by,
                'validatedBy' => $challenge->validated_by,
                'evaluatedBy' => $answer->evaluated_by,
            ],
        ];
    }
}
