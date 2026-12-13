<?php

declare(strict_types=1);

namespace App\Data;

/**
 * What the LLM judges in language about the pull request I opened as the author; the scores come from PHP.
 */
final readonly class AuthorPullRequestJudgement
{
    /**
     * @param  list<bool>  $commitsDescribeChange  one per commit, in order
     */
    public function __construct(
        public array $commitsDescribeChange,
        public bool $titleClear,
        public bool $saysWhat,
        public bool $saysWhy,
        public bool $saysHowToTest,
        public string $feedback,
    ) {}
}
