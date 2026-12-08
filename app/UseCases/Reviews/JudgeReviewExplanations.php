<?php

declare(strict_types=1);

namespace App\UseCases\Reviews;

use App\Data\AnswerKey;
use App\Data\CommentMatch;
use App\Data\ExplanationJudgement;
use App\Data\LlmRequest;
use App\Data\PullRequestFile;
use App\Enums\LlmTask;
use App\Services\Llm\JsonLlmService;
use App\Services\Llm\PromptLoader;
use App\Services\PullRequests\PullRequestFilesText;

/**
 * The validator judges only what needs language: whether a comment on the right line explains the real problem.
 */
final class JudgeReviewExplanations
{
    public function __construct(
        private readonly JsonLlmService $jsonLlmService,
        private readonly PromptLoader $promptLoader,
        private readonly PullRequestFilesText $filesText,
    ) {}

    /**
     * @param  list<PullRequestFile>  $files
     * @param  list<CommentMatch>  $matches
     * @return array<int, ExplanationJudgement> Keyed by the position of the comment in $matches.
     */
    public function execute(array $files, AnswerKey $answerKey, array $matches): array
    {
        $commentsToJudge = [];

        foreach ($matches as $position => $match) {
            if ($match->issueIndex === null) {
                continue;
            }

            $issue = $answerKey->issues[$match->issueIndex];
            $commentsToJudge[] = [
                'comment_index' => $position,
                'comment_file' => $match->comment->file,
                'comment_line' => $match->comment->line,
                'comment' => $match->comment->body,
                'real_problem' => ['file' => $issue->file, 'lines' => $issue->lines->label(), 'title' => $issue->title, 'explanation' => $issue->explanation],
            ];
        }

        if ($commentsToJudge === []) {
            return [];
        }

        $commentedPaths = array_column($commentsToJudge, 'comment_file');
        $commentedFiles = array_values(array_filter($files, fn (PullRequestFile $file): bool => in_array($file->path, $commentedPaths, true)));

        $userPrompt = "Code:\n".$this->filesText->format($commentedFiles)
            ."\n\nComments to judge:\n".json_encode($commentsToJudge, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR);

        $payload = $this->jsonLlmService->request(
            new LlmRequest(LlmTask::JudgeReviewExplanations, $this->promptLoader->load('judge_review_explanations', []), $userPrompt),
            [
                'judgements' => ['required', 'array', 'size:'.count($commentsToJudge)],
                'judgements.*.comment_index' => ['required', 'integer', 'distinct', 'in:'.implode(',', array_column($commentsToJudge, 'comment_index'))],
                'judgements.*.correct' => ['required', 'boolean'],
                'judgements.*.feedback' => ['required', 'string'],
            ],
        )->payload;

        $judgements = [];

        foreach ($payload['judgements'] as $judgement) {
            $judgements[(int) $judgement['comment_index']] = new ExplanationJudgement((bool) $judgement['correct'], $judgement['feedback']);
        }

        return $judgements;
    }
}
