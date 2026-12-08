<?php

declare(strict_types=1);

namespace App\Data;

/**
 * One line that ran: the state right after a simple line, or the state when a control line
 * (if, loop, return, throw, break, continue) was reached.
 */
final readonly class ExecutionStep
{
    /**
     * @param  array<string, string>  $variables  variable name (without $) => value written as PHP
     */
    public function __construct(
        public int $line,
        public string $function,
        public int $depth,
        public array $variables,
    ) {}
}
