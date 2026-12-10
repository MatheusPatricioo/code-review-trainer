<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Data\AnswerKeyAuditComparison;
use App\Data\AuditComparison;
use App\Data\AuditOutcome;
use App\Enums\AuditKind;
use App\Enums\PullRequestOrigin;
use App\Enums\PullRequestStatus;
use App\Enums\ReviewStatus;
use App\Models\EvaluationAudit;
use App\Models\PullRequest;
use App\Models\Review;

final class EvaluationAuditRepository
{
    public function createForReview(Review $review, string $auditor, float $score, AuditComparison $comparison, ?string $notes): EvaluationAudit
    {
        return EvaluationAudit::query()->create([
            'kind' => AuditKind::Review,
            'review_id' => $review->id,
            'pull_request_id' => $review->pull_request_id,
            'auditor' => $auditor,
            'score' => $score,
            'passed' => $comparison->auditPassed,
            'agreed' => $comparison->agreed,
            'divergences' => $comparison->divergences,
            'notes' => $notes,
        ]);
    }

    public function createForAnswerKey(PullRequest $pullRequest, string $auditor, AnswerKeyAuditComparison $comparison): EvaluationAudit
    {
        return EvaluationAudit::query()->create([
            'kind' => AuditKind::AnswerKey,
            'pull_request_id' => $pullRequest->id,
            'auditor' => $auditor,
            'agreed' => $comparison->agreed,
            'divergences' => $comparison->divergences,
        ]);
    }

    /**
     * Evaluated reviews the validator has not audited yet, in random order.
     *
     * @return list<int>
     */
    public function reviewIdsToAudit(int $count): array
    {
        return Review::query()
            ->where('status', ReviewStatus::Evaluated)
            ->whereNotNull('final_score')
            ->whereDoesntHave('audits', fn ($query) => $query->where('auditor', '!=', EvaluationAudit::HUMAN_AUDITOR))
            ->inRandomOrder()
            ->limit($count)
            ->pluck('id')
            ->map(fn (mixed $id): int => (int) $id)
            ->all();
    }

    /**
     * A random sample of evaluated reviews, for the human audit.
     *
     * @return list<Review>
     */
    public function randomEvaluatedReviews(int $count): array
    {
        return Review::query()
            ->with(['pullRequest', 'comments', 'conceptQuestion'])
            ->where('status', ReviewStatus::Evaluated)
            ->whereNotNull('final_score')
            ->inRandomOrder()
            ->limit($count)
            ->get()
            ->all();
    }

    /**
     * Ready pull requests whose answer key was not audited yet, in random order.
     *
     * @return list<int>
     */
    public function answerKeyPullRequestIdsToAudit(int $count): array
    {
        return PullRequest::query()
            ->where('status', PullRequestStatus::Ready)
            ->whereNotExists(fn ($query) => $query->from('evaluation_audits')
                ->whereColumn('evaluation_audits.pull_request_id', 'pull_requests.id')
                ->where('evaluation_audits.kind', AuditKind::AnswerKey->value))
            ->inRandomOrder()
            ->limit($count)
            ->pluck('id')
            ->map(fn (mixed $id): int => (int) $id)
            ->all();
    }

    /**
     * @return list<AuditOutcome>
     */
    public function outcomes(AuditKind $kind, bool $onlyRealBugs = false): array
    {
        return EvaluationAudit::query()
            ->with('pullRequest')
            ->where('kind', $kind)
            ->when($onlyRealBugs, fn ($query) => $query->whereHas('pullRequest', fn ($pullRequests) => $pullRequests->where('origin', PullRequestOrigin::RealBug)))
            ->get()
            ->map(fn (EvaluationAudit $audit): AuditOutcome => new AuditOutcome(
                $audit->pullRequest->level->value,
                $audit->pullRequest->domain,
                $audit->agreed,
            ))
            ->all();
    }

    /**
     * The audits that did not agree, newest first, for the audit page.
     *
     * @return list<EvaluationAudit>
     */
    public function disagreements(int $limit): array
    {
        return EvaluationAudit::query()
            ->with(['pullRequest', 'review'])
            ->where('agreed', false)
            ->latest('id')
            ->limit($limit)
            ->get()
            ->all();
    }
}
