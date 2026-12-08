<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Data\ReviewComment;
use App\Enums\ReviewVerdict;
use App\Models\PullRequest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

final class SubmitReviewRequest extends FormRequest
{
    /**
     * Comment rows left completely empty in the form are ignored.
     */
    protected function prepareForValidation(): void
    {
        $comments = array_values(array_filter(
            (array) $this->input('comments', []),
            fn (mixed $comment): bool => is_array($comment) && (trim((string) ($comment['line'] ?? '')) !== '' || trim((string) ($comment['body'] ?? '')) !== ''),
        ));

        $this->merge(['comments' => $comments]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'verdict' => ['required', Rule::enum(ReviewVerdict::class)],
            'comments' => ['array', 'max:20'],
            'comments.*.file' => ['required', 'string', Rule::in(array_keys($this->lineCountByFile()))],
            'comments.*.line' => ['required', 'integer', 'min:1'],
            'comments.*.body' => ['required', 'string', 'max:2000'],
        ];
    }

    /**
     * A comment must point to an existing line of its file.
     *
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            $lineCountByFile = $this->lineCountByFile();

            foreach ((array) $this->input('comments', []) as $index => $comment) {
                $lineCount = $lineCountByFile[$comment['file'] ?? ''] ?? null;

                if ($lineCount !== null && is_numeric($comment['line'] ?? null) && (int) $comment['line'] > $lineCount) {
                    $validator->errors()->add("comments.{$index}.line", "O arquivo {$comment['file']} tem só {$lineCount} linhas.");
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
            'comments.*.file' => 'arquivo do comentário',
            'comments.*.line' => 'linha do comentário',
            'comments.*.body' => 'texto do comentário',
        ];
    }

    /**
     * @return list<ReviewComment>
     */
    public function comments(): array
    {
        return array_map(
            fn (array $comment): ReviewComment => new ReviewComment(
                (string) $comment['file'],
                (int) $comment['line'],
                mb_scrub(trim((string) $comment['body']), 'UTF-8'),
            ),
            $this->validated('comments', []),
        );
    }

    public function verdict(): ReviewVerdict
    {
        return ReviewVerdict::from((string) $this->validated('verdict'));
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
