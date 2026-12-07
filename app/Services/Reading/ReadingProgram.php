<?php

declare(strict_types=1);

namespace App\Services\Reading;

use App\Data\ExecutedValue;
use App\Exceptions\InvalidProgramOutputException;

/**
 * Builds the program that runs a reading exercise and reads what it printed.
 */
final class ReadingProgram
{
    public function build(string $functionCode, string $callExpression): string
    {
        $functionCode = trim((string) preg_replace('/^\s*<\?php\s*/', '', $functionCode));

        return <<<PHP
            <?php

            declare(strict_types=1);

            {$functionCode}

            \$result = {$callExpression};

            echo json_encode(['export' => var_export(\$result, true), 'json' => json_encode(\$result)], JSON_THROW_ON_ERROR);

            PHP;
    }

    public function parseOutput(string $output): ExecutedValue
    {
        $printed = json_decode(trim($output), true);

        if (! is_array($printed) || ! is_string($printed['export'] ?? null) || ! is_string($printed['json'] ?? null)) {
            throw InvalidProgramOutputException::from($output);
        }

        return new ExecutedValue($printed['export'], $printed['json']);
    }
}
