<?php

declare(strict_types=1);

namespace App\UseCases\Reviews;

use App\Data\AcceptableAlternative;
use App\Data\AnswerKey;
use App\Data\AnswerKeyIssue;
use App\Data\CommentJudgement;
use App\Data\CommentMatch;
use App\Data\Distractor;
use App\Data\LlmRequest;
use App\Data\PullRequestFile;
use App\Data\ReviewJudgement;
use App\Enums\LlmTask;
use App\Services\Llm\JsonLlmService;
use App\Services\Llm\PromptLoader;
use App\Services\PullRequests\PullRequestFilesText;
use Illuminate\Validation\Rule;

/**
 * One call to the validator (another provider than the generator) for what needs language: the explanation,
 * quality and feedback of each comment, the prioritization, the score of the concept answer and whether the
 * self-explanation is right (feature 13).
 */
final class AskValidatorToJudgeReview
{
    private const int JSON_FLAGS = JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR;

    public function __construct(
        private readonly JsonLlmService $jsonLlmService,
        private readonly PromptLoader $promptLoader,
        private readonly PullRequestFilesText $filesText,
    ) {}

    /**
     * @param  list<PullRequestFile>  $files
     * @param  list<CommentMatch>  $matches
     */
    public function execute(array $files, AnswerKey $answerKey, ?string $generalComment, array $matches, ?string $conceptAnswer, ?string $selfExplanation): ReviewJudgement
    {
        $commentCount = count($matches);

        $response = $this->jsonLlmService->request(
            new LlmRequest(
                LlmTask::JudgeReviewExplanations,
                $this->promptLoader->load('evaluate_review', []),
                $this->userPrompt($files, $answerKey, $generalComment, $matches, $conceptAnswer, $selfExplanation),
            ),
            [
                'comments' => ['present', 'array', 'size:'.$commentCount],
                'comments.*.comment_index' => ['required', 'integer', 'distinct', Rule::in(range(0, max(0, $commentCount - 1)))],
                'comments.*.explanation_correct' => ['required', 'boolean'],
                'comments.*.quality' => ['required', 'numeric', 'between:0,10'],
                'comments.*.feedback' => ['present', 'string'],
                'prioritization_score' => ['required', 'numeric', 'between:0,10'],
                'concept_answer' => ['required', 'array'],
                'concept_answer.score' => ['required', 'numeric', 'between:0,10'],
                'concept_answer.feedback' => ['present', 'string'],
                'self_explanation' => ['required', 'array'],
                'self_explanation.correct' => ['required', 'boolean'],
                'self_explanation.feedback' => ['present', 'string'],
                'feedback' => ['required', 'string'],
            ],
        );
        $payload = $response->payload;

        $byIndex = [];

        foreach ($payload['comments'] as $comment) {
            $byIndex[(int) $comment['comment_index']] = new CommentJudgement(
                (bool) $comment['explanation_correct'],
                $this->rate($comment['quality']),
                (string) $comment['feedback'],
            );
        }

        ksort($byIndex);

        return new ReviewJudgement(
            array_values($byIndex),
            $this->rate($payload['prioritization_score']),
            $this->rate($payload['concept_answer']['score']),
            (string) $payload['concept_answer']['feedback'],
            (bool) $payload['self_explanation']['correct'],
            (string) $payload['self_explanation']['feedback'],
            (string) $payload['feedback'],
            $response->answeredBy(),
        );
    }

    /**
     * @param  list<PullRequestFile>  $files
     * @param  list<CommentMatch>  $matches
     */
    private function userPrompt(array $files, AnswerKey $answerKey, ?string $generalComment, array $matches, ?string $conceptAnswer, ?string $selfExplanation): string
    {
        $answerKeyItems = [
            'issues' => array_map(fn (AnswerKeyIssue $issue): array => $this->issueData($issue), $answerKey->issues),
            'acceptable_alternative_findings' => array_map(fn (AcceptableAlternative $alternative): array => [
                'file' => $alternative->file, 'lines' => $alternative->lines->label(), 'explanation' => $alternative->explanation,
            ], $answerKey->acceptableAlternatives),
            'distractors' => array_map(fn (Distractor $distractor): array => [
                'file' => $distractor->file, 'lines' => $distractor->lines->label(), 'why_it_is_correct' => $distractor->whyItIsCorrect,
            ], $answerKey->distractors),
        ];

        $comments = array_map(fn (CommentMatch $match, int $position): array => [
            'comment_index' => $position,
            'file' => $match->comment->file,
            'lines' => $match->comment->lines->label(),
            'severity' => $match->comment->severity->value,
            'comment' => $match->comment->body,
            'suggested_fix' => $match->comment->suggestedFix,
            'answer_key_match' => $this->answerKeyMatch($answerKey, $match),
        ], $matches, array_keys($matches));

        $question = $answerKey->conceptQuestion;
        $conceptSection = $question === null
            ? 'There was no concept question: give "concept_answer" a score of 10 and an empty feedback.'
            : "Question: {$question->question}\nExpected answer: {$question->expectedAnswer}\nTrainee answer: ".($conceptAnswer ?? '');

        return "Pull request code:\n".$this->filesText->format($files)
            ."\n\nAnswer key:\n".json_encode($answerKeyItems, self::JSON_FLAGS)
            ."\n\nGeneral comment of the review:\n".($generalComment ?? '(none)')
            ."\n\nComments:\n".json_encode($comments, self::JSON_FLAGS)
            ."\n\nConcept question:\n".$conceptSection
            ."\n\nSelf-explanation (what the code does and why the trainee approves or rejects it):\n"
            .($selfExplanation ?? '(none: the review was sent before this question existed; set "correct" to true and an empty feedback)');
    }

    /**
     * @return array<string, mixed>
     */
    private function answerKeyMatch(AnswerKey $answerKey, CommentMatch $match): array
    {
        if ($match->issueIndex !== null) {
            return ['type' => 'issue', 'issue' => $this->issueData($answerKey->issues[$match->issueIndex])];
        }

        return ['type' => $match->isAlternative ? 'acceptable_alternative' : 'none'];
    }

    /**
     * @return array<string, string>
     */
    private function issueData(AnswerKeyIssue $issue): array
    {
        return [
            'id' => $issue->id,
            'file' => $issue->file,
            'lines' => $issue->lines->label(),
            'severity' => $issue->severity->value,
            'title' => $issue->title,
            'explanation' => $issue->explanation,
        ];
    }

    private function rate(mixed $scoreFromZeroToTen): float
    {
        return round((float) $scoreFromZeroToTen / 10, 3);
    }
}
