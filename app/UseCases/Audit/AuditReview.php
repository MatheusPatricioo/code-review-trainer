<?php

declare(strict_types=1);

namespace App\UseCases\Audit;

use App\Data\AcceptableAlternative;
use App\Data\AnswerKeyIssue;
use App\Data\Distractor;
use App\Data\LlmRequest;
use App\Data\ReviewAssessment;
use App\Enums\LlmTask;
use App\Models\EvaluationAudit;
use App\Models\Review;
use App\Models\ReviewComment;
use App\Repositories\EvaluationAuditRepository;
use App\Services\Audit\ReviewAuditComparator;
use App\Services\Llm\JsonLlmService;
use App\Services\Llm\LlmModelResolver;
use App\Services\Llm\PromptLoader;
use App\Services\PullRequests\PullRequestFilesText;
use Illuminate\Validation\Rule;

/**
 * The independent validator evaluates a review again (spec, section 8.9) from the pull request, the answer key and
 * the review itself, without the original score, metrics or feedback; the comparison is done in PHP.
 */
final class AuditReview
{
    private const int JSON_FLAGS = JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR;

    public function __construct(
        private readonly JsonLlmService $jsonLlmService,
        private readonly PromptLoader $promptLoader,
        private readonly LlmModelResolver $modelResolver,
        private readonly PullRequestFilesText $filesText,
        private readonly ReviewAuditComparator $comparator,
        private readonly EvaluationAuditRepository $audits,
    ) {}

    public function execute(Review $review): EvaluationAudit
    {
        // Resolved first: refuses (SameModelValidationException) before any call when the auditor is the generator or the judge.
        $auditor = $this->modelResolver->resolve(LlmTask::AuditEvaluation);

        $comments = $review->comments->values();
        $issueIds = array_map(fn (AnswerKeyIssue $issue): string => $issue->id, $review->pullRequest->answerKey()->issues);
        $commentIndexes = $comments->keys()->all();

        $payload = $this->jsonLlmService->request(
            new LlmRequest(LlmTask::AuditEvaluation, $this->promptLoader->load('audit_review', [
                'passing_score' => (string) config('scoring.passing_score'),
            ]), $this->userPrompt($review)),
            [
                'found_issue_ids' => ['present', 'array'],
                'found_issue_ids.*' => ['string', 'distinct', Rule::in($issueIds)],
                'false_positive_comment_indexes' => ['present', 'array'],
                'false_positive_comment_indexes.*' => ['integer', 'distinct', Rule::in($commentIndexes)],
                'verdict_correct' => ['required', 'boolean'],
                'score' => ['required', 'numeric', 'between:0,10'],
                'notes' => ['present', 'nullable', 'string'],
            ],
        )->payload;

        $original = new ReviewAssessment(
            score: (float) $review->final_score,
            foundIssueIds: $comments
                ->filter(fn (ReviewComment $comment): bool => $comment->matched_issue_id !== null && $comment->explanation_correct === true)
                ->map(fn (ReviewComment $comment): string => (string) $comment->matched_issue_id)
                ->unique()
                ->values()
                ->all(),
            falsePositiveCommentIndexes: $comments->filter(fn (ReviewComment $comment): bool => $comment->is_false_positive === true)->keys()->all(),
            verdictCorrect: $review->verdict_correct,
        );

        $auditScore = round((float) $payload['score'], 1);
        $audit = new ReviewAssessment(
            score: $auditScore,
            foundIssueIds: array_values(array_map('strval', $payload['found_issue_ids'])),
            falsePositiveCommentIndexes: array_values(array_map('intval', $payload['false_positive_comment_indexes'])),
            verdictCorrect: (bool) $payload['verdict_correct'],
        );

        return $this->audits->createForReview(
            $review,
            "{$auditor->provider}/{$auditor->model}",
            $auditScore,
            $this->comparator->compare($original, $audit),
            trim((string) $payload['notes']) ?: null,
        );
    }

    /**
     * Only what the trainee did: the evaluation (score, metrics, matches and feedback) stays out.
     */
    private function userPrompt(Review $review): string
    {
        $pullRequest = $review->pullRequest;
        $answerKey = $pullRequest->answerKey();

        $answerKeyItems = [
            'issues' => array_map(fn (AnswerKeyIssue $issue): array => [
                'id' => $issue->id,
                'file' => $issue->file,
                'lines' => $issue->lines->label(),
                'severity' => $issue->severity->value,
                'title' => $issue->title,
                'explanation' => $issue->explanation,
            ], $answerKey->issues),
            'acceptable_alternative_findings' => array_map(fn (AcceptableAlternative $alternative): array => [
                'file' => $alternative->file, 'lines' => $alternative->lines->label(), 'explanation' => $alternative->explanation,
            ], $answerKey->acceptableAlternatives),
            'code_that_is_correct' => array_map(fn (Distractor $distractor): array => [
                'file' => $distractor->file, 'lines' => $distractor->lines->label(), 'why' => $distractor->whyItIsCorrect,
            ], $answerKey->distractors),
        ];

        $comments = $review->comments->values()->map(fn (ReviewComment $comment, int $index): array => [
            'comment_index' => $index,
            'file' => $comment->file,
            'lines' => $comment->lines()->label(),
            'severity' => $comment->severity->value,
            'comment' => $comment->body,
            'suggested_fix' => $comment->suggested_fix,
        ])->all();

        $question = $answerKey->conceptQuestion;
        $conceptSection = $question === null
            ? '(no concept question)'
            : "Question: {$question->question}\nExpected answer: {$question->expectedAnswer}\nTrainee answer: ".($review->conceptQuestion?->answer ?? '(none)');

        return "Pull request ({$pullRequest->level->value}, {$pullRequest->domain} / {$pullRequest->topic}):\n{$pullRequest->title}\n{$pullRequest->description}"
            ."\n\nCode:\n".$this->filesText->format($pullRequest->files())
            ."\n\nAnswer key:\n".json_encode($answerKeyItems, self::JSON_FLAGS)
            ."\n\nTrainee action: {$review->action->value}"
            ."\n\nTrainee general comment:\n".($review->general_comment ?? '(none)')
            ."\n\nTrainee comments:\n".json_encode($comments, self::JSON_FLAGS)
            ."\n\nConcept question:\n".$conceptSection;
    }
}
