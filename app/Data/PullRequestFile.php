<?php

declare(strict_types=1);

namespace App\Data;

/**
 * One file of a pull request. Answer key lines always refer to the file after the change.
 */
final readonly class PullRequestFile
{
    public function __construct(
        public string $path,
        // "added", "modified" or "deleted".
        public string $status,
        public string $before,
        public string $after,
    ) {}

    /**
     * @param  array{path: string, status: string, before: string, after: string}  $stored
     */
    public static function fromArray(array $stored): self
    {
        return new self($stored['path'], $stored['status'], $stored['before'], $stored['after']);
    }

    /**
     * @return array{path: string, status: string, before: string, after: string}
     */
    public function toArray(): array
    {
        return ['path' => $this->path, 'status' => $this->status, 'before' => $this->before, 'after' => $this->after];
    }
}
