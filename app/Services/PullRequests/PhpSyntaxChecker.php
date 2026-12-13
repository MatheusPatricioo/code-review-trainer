<?php

declare(strict_types=1);

namespace App\Services\PullRequests;

use ParseError;

/**
 * Parses PHP code without running it, to throw away generated pull requests that do not even compile.
 */
final class PhpSyntaxChecker
{
    public function findError(string $code): ?string
    {
        try {
            // @phpstan-ignore function.resultUnused (called for the ParseError it throws)
            token_get_all($code, TOKEN_PARSE);
        } catch (ParseError $error) {
            $lineText = trim(explode("\n", $code)[$error->getLine() - 1] ?? '');

            return "{$error->getMessage()} on line {$error->getLine()}: {$lineText}";
        }

        return null;
    }
}
