<?php

declare(strict_types=1);

namespace App\UseCases\Git;

use App\Contracts\GitHostingClient;
use App\Data\FetchedGitReview;
use App\Data\FetchedGitReviewComment;
use App\Data\ReviewSubmission;
use App\Data\SubmittedComment;
use App\Enums\Confidence;
use App\Exceptions\GitHostingException;
use App\Exceptions\PullRequestAlreadyReviewedException;
use App\Models\PullRequest;
use App\Models\Review;
use App\Repositories\TrainingSettingsRepository;
use App\Services\Git\GitReviewCommentParser;
use App\UseCases\Reviews\SubmitReview;

/**
 * Spec 3.2: reads the review I made on GitHub or GitLab and submits it like one made on the review page, so the
 * consequence, the concept question, the evaluation and the lesson follow as usual.
 */
final class FetchReviewFromGit
{
    /** The same limit of the review page: days with the pull request open are not time reviewing. */
    private const int MAX_TIME_SPENT_SECONDS = 86400;

    public function __construct(
        private readonly GitHostingClient $git,
        private readonly GitReviewCommentParser $commentParser,
        private readonly SubmitReview $submitReview,
        private readonly TrainingSettingsRepository $settings,
    ) {}

    /**
     * Null while there is no submitted review there. The explanation and the confidence are asked in the app: GitHub
     * and GitLab have no place for them.
     *
     * @throws GitHostingException
     * @throws PullRequestAlreadyReviewedException
     */
    public function execute(PullRequest $pullRequest, ?string $selfExplanation = null, ?Confidence $confidence = null): ?Review
    {
        $this->ensureSameRepository($pullRequest);
        $fetched = $this->git->fetchReview((int) $pullRequest->git_number);

        if ($fetched === null) {
            return null;
        }

        $body = trim(mb_scrub($fetched->body, 'UTF-8'));

        return $this->submitReview->execute($pullRequest, new ReviewSubmission(
            $fetched->action,
            $body === '' ? null : $body,
            $this->comments($pullRequest, $fetched),
            $this->timeSpentSeconds($pullRequest, $fetched),
            $selfExplanation,
            $confidence,
        ));
    }

    /**
     * Only comments inside the files of the pull request, as the review page demands.
     *
     * @return list<SubmittedComment>
     */
    private function comments(PullRequest $pullRequest, FetchedGitReview $fetched): array
    {
        $lineCounts = $pullRequest->commentableLineCounts();

        return array_values(array_map($this->commentParser->parse(...), array_filter(
            $fetched->comments,
            fn (FetchedGitReviewComment $comment): bool => max($comment->lineStart, $comment->lineEnd) <= ($lineCounts[$comment->path] ?? 0),
        )));
    }

    private function timeSpentSeconds(PullRequest $pullRequest, FetchedGitReview $fetched): int
    {
        $seconds = $fetched->submittedAt->getTimestamp() - $pullRequest->git_published_at->getTimestamp();

        return min(max($seconds, 0), self::MAX_TIME_SPENT_SECONDS);
    }

    /**
     * The settings may point to another repository since the pull request was opened: the same number there is another one.
     */
    private function ensureSameRepository(PullRequest $pullRequest): void
    {
        $settings = $this->settings->current();
        $provider = $settings->git_provider ?? (string) config('git.provider');
        $repository = $settings->git_repository ?? (string) config('git.repository');

        if ($pullRequest->git_provider !== $provider || stripos((string) $pullRequest->git_url, "/{$repository}/") === false) {
            throw new GitHostingException("o PR foi aberto em {$pullRequest->git_url}, e as configurações apontam para {$repository} ({$provider}).");
        }
    }
}
