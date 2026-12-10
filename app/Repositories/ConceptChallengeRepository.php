<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Data\ConceptAnswerJudgement;
use App\Data\ConceptAnswerScore;
use App\Data\GeneratedConceptChallenge;
use App\Data\ReviewRecord;
use App\Enums\ChallengeType;
use App\Enums\ConceptAnswerStatus;
use App\Enums\Level;
use App\Enums\PullRequestStatus;
use App\Models\ConceptAnswer;
use App\Models\ConceptChallenge;
use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;

final class ConceptChallengeRepository
{
    public function create(GeneratedConceptChallenge $challenge): ConceptChallenge
    {
        return ConceptChallenge::query()->create([
            'track' => $challenge->level->track(),
            'level' => $challenge->level,
            'domain' => $challenge->domain,
            'topic' => $challenge->topic,
            'type' => $challenge->type,
            'difficulty' => $challenge->difficulty,
            'statement' => $challenge->statement,
            'answer_key' => $challenge->answerKey->toArray(),
            'status' => PullRequestStatus::Validating,
            'generated_by' => $challenge->generatedBy,
        ]);
    }

    public function markReady(ConceptChallenge $challenge, string $validatedBy): void
    {
        $challenge->update(['status' => PullRequestStatus::Ready, 'validated_by' => $validatedBy, 'validated_at' => now()]);
    }

    public function markRejected(ConceptChallenge $challenge, string $validatedBy, string $reason): void
    {
        $challenge->update(['status' => PullRequestStatus::Rejected, 'validated_by' => $validatedBy, 'validated_at' => now(), 'rejection_reason' => $reason]);
    }

    /**
     * A ready challenge I have not answered yet, closest to the asked difficulty.
     */
    public function nextReady(Level $level, ChallengeType $type, int $difficulty): ?ConceptChallenge
    {
        return ConceptChallenge::query()
            ->where('level', $level->value)
            ->where('type', $type->value)
            ->where('status', PullRequestStatus::Ready->value)
            ->whereDoesntHave('answer')
            ->orderByRaw('abs(difficulty - ?)', [$difficulty])
            ->oldest('id')
            ->first();
    }

    public function isWaitingForGeneration(Level $level, ChallengeType $type): bool
    {
        return ConceptChallenge::query()
            ->where('level', $level->value)
            ->where('type', $type->value)
            ->where('status', PullRequestStatus::Validating->value)
            ->exists();
    }

    public function saveAnswer(ConceptChallenge $challenge, string $answer): ConceptAnswer
    {
        return $challenge->answer()->create(['answer' => $answer, 'status' => ConceptAnswerStatus::AwaitingWhyAnswer]);
    }

    public function saveWhyAnswer(ConceptAnswer $answer, string $whyAnswer): void
    {
        $answer->update(['why_answer' => $whyAnswer, 'status' => ConceptAnswerStatus::Evaluating, 'evaluation_error' => null]);
    }

    public function saveEvaluation(ConceptAnswer $answer, ConceptAnswerJudgement $judgement, ConceptAnswerScore $score): void
    {
        $answer->update([
            'status' => ConceptAnswerStatus::Evaluated,
            'covered_key_points' => array_values(array_unique($judgement->coveredKeyPoints)),
            'wrong_statements' => $judgement->wrongStatements,
            'why_verdict' => $judgement->whyVerdict,
            'answer_score' => $score->answerScore,
            'why_score' => $score->whyScore,
            'final_score' => $score->finalScore,
            'passed' => $score->passed,
            'feedback' => $judgement->feedback,
            'evaluated_by' => $judgement->judgedBy,
            'evaluated_at' => now(),
        ]);
    }

    /**
     * My evaluated answers of a level as records for the level rules. A concept answer has no comments, so it counts in
     * the averages and never in the false positive rate.
     *
     * @return list<ReviewRecord>
     */
    public function evaluatedRecords(Level $level, ?CarbonImmutable $since): array
    {
        return ConceptAnswer::query()
            ->with('challenge')
            ->where('status', ConceptAnswerStatus::Evaluated->value)
            ->whereHas('challenge', fn ($query) => $query->where('level', $level->value))
            ->when($since !== null, fn ($query) => $query->where('evaluated_at', '>=', $since))
            ->orderBy('evaluated_at')
            ->orderBy('id')
            ->get()
            ->map(fn (ConceptAnswer $answer): ReviewRecord => new ReviewRecord(
                evaluatedAt: $answer->evaluated_at->toImmutable(),
                domain: $answer->challenge->domain,
                topic: $answer->challenge->topic,
                finalScore: (float) $answer->final_score,
                passed: (bool) $answer->passed,
                detectionRate: null,
                falsePositiveCount: 0,
                verdictCorrect: (bool) $answer->passed,
                severityAccuracy: null,
                speedRatio: 1.0,
                timeSpentSeconds: 0,
            ))
            ->all();
    }

    public function restartEvaluation(ConceptAnswer $answer): void
    {
        $answer->update(['status' => ConceptAnswerStatus::Evaluating, 'evaluation_error' => null]);
    }

    public function markEvaluationFailed(ConceptAnswer $answer, string $error): void
    {
        $answer->update(['status' => ConceptAnswerStatus::Failed, 'evaluation_error' => $error]);
    }

    /**
     * Rejected before the cutoff and never answered.
     */
    public function deleteRejectedBefore(Carbon $cutoff): int
    {
        return ConceptChallenge::query()->where('status', PullRequestStatus::Rejected)->where('updated_at', '<', $cutoff)->whereDoesntHave('answer')->delete();
    }
}
