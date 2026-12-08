<?php

declare(strict_types=1);

namespace CodeRunner;

final readonly class Response
{
    /**
     * @param  array<string, mixed>  $body
     */
    public function __construct(
        public int $status,
        public array $body,
    ) {}

    public static function error(int $status, string $message): self
    {
        return new self($status, ['error' => $message]);
    }
}
