<?php

declare(strict_types=1);

namespace App\UseCases\Reviews;

use App\Data\AnswerKey;
use App\Data\CommentMatch;
use App\Data\ExplanationJudgement;
use App\Data\LlmRequest;
use App\Enums\LlmTask;
use App\Services\Llm\JsonLlmService;
use App\Services\Llm\PromptLoader;
use App\Services\PullRequests\NumberedCode;

/**
 * The validator judges only what needs language: whether a comment on the right line explains the real problem.
 */
final class JudgeReviewExplanations
{
    public function __construct(
        private readonly JsonLlmService $jsonLlmService,
        private readonly PromptLoader $promptLoader,
        private readonly NumberedCode $numberedCode,
    ) {}

    /**
     * @param  list<CommentMatch>  $matches
     * @return array<int, ExplanationJudgement> Keyed by the position of the comment in $matches.
     */
    public function execute(string $code, AnswerKey $answerKey, array $matches): array
    {
        $commentsToJudge = [];

        foreach ($matches as $position => $match) {
            if ($match->issueIndex === null) {
                continue;
            }

            $issue = $answerKey->issues[$match->issueIndex];
            $commentsToJudge[] = [
                'comment_index' => $position,
                'comment_line' => $match->comment->line,
                'comment' => $match->comment->body,
                'real_problem' => ['lines' => $issue->lines->label(), 'title' => $issue->title, 'explanation' => $issue->explanation],
            ];
        }

        if ($commentsToJudge === []) {
            return [];
        }

        $userPrompt = "Code:\n".$this->numberedCode->format($code)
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
