<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Data\ReviewComment;
use App\Enums\ReviewVerdict;
use App\Models\PullRequest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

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
        /** @var PullRequest $pullRequest */
        $pullRequest = $this->route('pullRequest');
        $lineCount = count(explode("\n", $pullRequest->files()[0]->after));

        return [
            'verdict' => ['required', Rule::enum(ReviewVerdict::class)],
            'comments' => ['array', 'max:20'],
            'comments.*.line' => ['required', 'integer', 'min:1', 'max:'.$lineCount],
            'comments.*.body' => ['required', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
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
            fn (array $comment): ReviewComment => new ReviewComment((int) $comment['line'], mb_scrub(trim((string) $comment['body']), 'UTF-8')),
            $this->validated('comments', []),
        );
    }

    public function verdict(): ReviewVerdict
    {
        return ReviewVerdict::from((string) $this->validated('verdict'));
    }
}
