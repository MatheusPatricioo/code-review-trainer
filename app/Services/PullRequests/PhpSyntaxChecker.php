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
            token_get_all($code, TOKEN_PARSE);
        } catch (ParseError $error) {
            return "{$error->getMessage()} on line {$error->getLine()}";
        }

        return null;
    }
}
