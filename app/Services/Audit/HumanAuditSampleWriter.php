<?php

declare(strict_types=1);

namespace App\Services\Audit;

use App\Data\AnswerKeyIssue;
use App\Models\Review;
use App\Models\ReviewComment;
use App\Services\PullRequests\PullRequestFilesText;

/**
 * The sample a senior developer grades by hand (spec, section 8.9): each review with its pull request, answer key and
 * what the trainee did, without the original score, and a line to fill in with the grade.
 */
final class HumanAuditSampleWriter
{
    public function __construct(private readonly PullRequestFilesText $filesText) {}

    /**
     * @param  list<Review>  $reviews
     */
    public function write(array $reviews): string
    {
        $lines = [
            '# Amostra para auditoria humana',
            '',
            'Para cada review, leia o PR, o gabarito e o que foi feito, e preencha a linha "'.HumanAuditParser::GRADE_LABEL.'" com uma nota de 0 a 10',
            '(aprova com '.config('scoring.passing_score').' ou mais). Depois, cole o arquivo na tela de auditoria. Não apague as linhas "<!-- review:... -->".',
            '',
        ];

        foreach ($reviews as $review) {
            array_push($lines, ...$this->block($review));
        }

        return implode("\n", $lines)."\n";
    }

    /**
     * @return list<string>
     */
    private function block(Review $review): array
    {
        $pullRequest = $review->pullRequest;
        $answerKey = $pullRequest->answerKey();

        $lines = [
            '---',
            '',
            "<!-- review:{$review->id} -->",
            "## Review {$review->id}: {$pullRequest->title}",
            '',
            "Nível {$pullRequest->level->value} · {$pullRequest->domain} / {$pullRequest->topic}",
            '',
            $pullRequest->description,
            '',
            '### Código',
            '',
            '```',
            rtrim($this->filesText->format($pullRequest->files())),
            '```',
            '',
            '### Gabarito',
            '',
        ];

        if ($answerKey->issues === []) {
            $lines[] = 'Sem problemas: o PR está correto.';
        }

        foreach ($answerKey->issues as $issue) {
            $lines[] = $this->issueLine($issue);
        }

        $lines[] = '';
        $lines[] = '### Review';
        $lines[] = '';
        $lines[] = "Ação: {$review->action->value}";
        $lines[] = '';
        $lines[] = 'Comentário geral: '.($review->general_comment ?? '(nenhum)');
        $lines[] = '';

        foreach ($review->comments as $comment) {
            $lines[] = $this->commentLine($comment);
        }

        $question = $answerKey->conceptQuestion;

        if ($question !== null) {
            $lines[] = '';
            $lines[] = "Pergunta de porquê: {$question->question}";
            $lines[] = "Resposta esperada: {$question->expectedAnswer}";
            $lines[] = 'Resposta dada: '.($review->conceptQuestion?->answer ?? '(nenhuma)');
        }

        $lines[] = '';
        $lines[] = HumanAuditParser::GRADE_LABEL.' ';
        $lines[] = '';

        return $lines;
    }

    private function issueLine(AnswerKeyIssue $issue): string
    {
        return "- [{$issue->severity->value}] {$issue->title} ({$issue->file}, linhas {$issue->lines->label()}): {$issue->explanation}";
    }

    private function commentLine(ReviewComment $comment): string
    {
        $line = "- {$comment->file}, linhas {$comment->lines()->label()} [{$comment->severity->value}]: {$comment->body}";

        return $comment->suggested_fix === null ? $line : "{$line} (sugestão: {$comment->suggested_fix})";
    }
}
