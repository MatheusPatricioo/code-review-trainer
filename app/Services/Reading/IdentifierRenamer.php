<?php

declare(strict_types=1);

namespace App\Services\Reading;

/**
 * Renames a function or method everywhere it is declared or called, keeping the code exactly as written.
 * Works on PHP tokens, so variables ($name) and strings ('name') with the same text are left alone.
 */
final class IdentifierRenamer
{
    public function rename(string $code, string $from, string $to): string
    {
        $renamed = '';

        foreach ($this->tokens($code) as $token) {
            $renamed .= $this->isIdentifier($token, $from) ? $to : $token->text;
        }

        return $renamed;
    }

    public function declares(string $code, string $name): bool
    {
        $meaningful = array_values(array_filter($this->tokens($code), fn (\PhpToken $token): bool => ! $token->isIgnorable()));

        foreach ($meaningful as $index => $token) {
            if ($token->is(T_FUNCTION) && isset($meaningful[$index + 1]) && $this->isIdentifier($meaningful[$index + 1], $name)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return list<\PhpToken>
     */
    private function tokens(string $code): array
    {
        // The code has no opening tag; the one added here is dropped again.
        return array_slice(\PhpToken::tokenize("<?php\n".$code), 1);
    }

    private function isIdentifier(\PhpToken $token, string $name): bool
    {
        return $token->is(T_STRING) && $token->text === $name;
    }
}
