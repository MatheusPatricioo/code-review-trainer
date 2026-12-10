<?php

declare(strict_types=1);

namespace App\Http\Presenters\PullRequests;

use App\Data\PullRequestFile;
use App\Models\PullRequest;
use App\Services\PullRequests\DiffBuilder;

/**
 * The props of a pull request as the reviewer sees it: title, description and each file's diff. Never the answer key.
 */
final class PullRequestPresenter
{
    public function __construct(private readonly DiffBuilder $diffBuilder) {}

    /**
     * @return array{id: int, title: string, description: string, domain: string, topic: string, difficulty: int, language: string, files: list<array{path: string, status: string, diff: string}>}
     */
    public function present(PullRequest $pullRequest): array
    {
        return [
            'id' => $pullRequest->id,
            'title' => $pullRequest->title,
            'description' => $pullRequest->description,
            'domain' => $pullRequest->domain,
            'topic' => $pullRequest->topic,
            'difficulty' => $pullRequest->difficulty,
            'language' => $pullRequest->language,
            'files' => array_map(fn (PullRequestFile $file): array => [
                'path' => $file->path,
                'status' => $file->status,
                'diff' => $this->diffBuilder->buildForDisplay($file),
            ], $pullRequest->files()),
        ];
    }

    /**
     * @return array{id: int, title: string, url: string, status: string}
     */
    public function presentInList(PullRequest $pullRequest): array
    {
        return [
            'id' => $pullRequest->id,
            'title' => $pullRequest->title,
            'url' => route('pull-requests.show', $pullRequest),
            'status' => match (true) {
                $pullRequest->review === null => 'Aguardando review',
                $pullRequest->review->final_score === null => 'Review enviado',
                default => 'Nota '.number_format((float) $pullRequest->review->final_score, 1, ',', ''),
            },
        ];
    }
}
