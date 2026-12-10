<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Data\LineRange;
use App\Data\ReviewSubmission;
use App\Data\SubmittedComment;
use App\Enums\Confidence;
use App\Enums\ReviewAction;
use App\Enums\Severity;
use App\Models\PullRequest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

final class SubmitReviewRequest extends FormRequest
{
    /**
     * Comment rows left completely empty are ignored; a comment without an end line covers only its start line.
     */
    protected function prepareForValidation(): void
    {
        $comments = [];

        foreach ((array) $this->input('comments', []) as $comment) {
            if (! is_array($comment) || (trim((string) ($comment['line_start'] ?? '')) === '' && trim((string) ($comment['body'] ?? '')) === '')) {
                continue;
            }

            if (trim((string) ($comment['line_end'] ?? '')) === '') {
                $comment['line_end'] = $comment['line_start'] ?? null;
            }

            $comments[] = $comment;
        }

        $this->merge(['comments' => $comments]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'action' => ['required', Rule::enum(ReviewAction::class)],
            'general_comment' => ['nullable', 'string', 'max:5000', Rule::requiredIf(fn (): bool => $this->input('action') === ReviewAction::RequestChanges->value)],
            'time_spent_seconds' => ['required', 'integer', 'min:0', 'max:86400'],
            // One or two sentences (feature 13).
            'self_explanation' => ['required', 'string', 'max:500'],
            'confidence' => ['required', Rule::enum(Confidence::class)],
            'comments' => ['array', 'max:30'],
            'comments.*.file' => ['required', 'string', Rule::in(array_keys($this->lineCountByFile()))],
            'comments.*.line_start' => ['required', 'integer', 'min:1'],
            'comments.*.line_end' => ['required', 'integer', 'gte:comments.*.line_start'],
            'comments.*.severity' => ['required', Rule::enum(Severity::class)],
            'comments.*.body' => ['required', 'string', 'max:2000'],
            'comments.*.suggested_fix' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * A comment must stay inside its file.
     *
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            $lineCountByFile = $this->lineCountByFile();

            foreach ((array) $this->input('comments', []) as $index => $comment) {
                $lineCount = $lineCountByFile[$comment['file'] ?? ''] ?? null;

                if ($lineCount !== null && is_numeric($comment['line_end'] ?? null) && (int) $comment['line_end'] > $lineCount) {
                    $validator->errors()->add("comments.{$index}.line_end", "O arquivo {$comment['file']} tem só {$lineCount} linhas.");
                }
            }
        }];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'general_comment' => 'comentário geral',
            'self_explanation' => 'explicação',
            'confidence' => 'confiança',
            'comments.*.file' => 'arquivo do comentário',
            'comments.*.line_start' => 'linha inicial do comentário',
            'comments.*.line_end' => 'linha final do comentário',
            'comments.*.severity' => 'gravidade do comentário',
            'comments.*.body' => 'texto do comentário',
            'comments.*.suggested_fix' => 'correção sugerida',
        ];
    }

    public function submission(): ReviewSubmission
    {
        $generalComment = trim((string) $this->validated('general_comment', ''));

        return new ReviewSubmission(
            ReviewAction::from((string) $this->validated('action')),
            $generalComment === '' ? null : mb_scrub($generalComment, 'UTF-8'),
            array_map(fn (array $comment): SubmittedComment => new SubmittedComment(
                (string) $comment['file'],
                new LineRange((int) $comment['line_start'], (int) $comment['line_end']),
                Severity::from((string) $comment['severity']),
                mb_scrub(trim((string) $comment['body']), 'UTF-8'),
                isset($comment['suggested_fix']) ? mb_scrub(trim((string) $comment['suggested_fix']), 'UTF-8') : null,
            ), $this->validated('comments', [])),
            (int) $this->validated('time_spent_seconds'),
            mb_scrub(trim((string) $this->validated('self_explanation')), 'UTF-8'),
            Confidence::from((string) $this->validated('confidence')),
        );
    }

    /**
     * Files that can be commented (a deleted file has no lines left) and how many lines each one has.
     *
     * @return array<string, int>
     */
    private function lineCountByFile(): array
    {
        /** @var PullRequest $pullRequest */
        $pullRequest = $this->route('pullRequest');
        $lineCountByFile = [];

        foreach ($pullRequest->files() as $file) {
            if ($file->status !== 'deleted') {
                $lineCountByFile[$file->path] = count(explode("\n", $file->after));
            }
        }

        return $lineCountByFile;
    }
}
