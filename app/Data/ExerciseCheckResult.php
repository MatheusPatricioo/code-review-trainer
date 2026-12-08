<?php

declare(strict_types=1);

namespace App\Data;

/**
 * The automatic check of my answer to a code exercise (spec, section 7, item 5): syntax first, then the tests.
 */
final readonly class ExerciseCheckResult
{
    public function __construct(
        public bool $syntaxOk,
        public ?bool $testsPassed,
        public string $message,
        public string $output,
    ) {}

    public function passed(): bool
    {
        return $this->syntaxOk && $this->testsPassed === true;
    }

    /**
     * @return array{syntax_ok: bool, tests_passed: bool|null, message: string, output: string}
     */
    public function toArray(): array
    {
        return [
            'syntax_ok' => $this->syntaxOk,
            'tests_passed' => $this->testsPassed,
            'message' => $this->message,
            'output' => $this->output,
        ];
    }

    /**
     * @param  array{syntax_ok: bool, tests_passed: bool|null, message: string, output: string}  $stored
     */
    public static function fromArray(array $stored): self
    {
        return new self($stored['syntax_ok'], $stored['tests_passed'], $stored['message'], $stored['output']);
    }
}
