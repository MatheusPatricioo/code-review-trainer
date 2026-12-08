<?php

declare(strict_types=1);

namespace Tests\Support;

use Illuminate\Support\Facades\Process;

/**
 * Runs a program written by the test itself in a local PHP process, to check generated programs end to end.
 * Only for trusted fixtures: exercise code (from the LLM or from me) runs only in the code-runner.
 */
trait RunsTrustedPhpLocally
{
    protected function runTrustedProgram(string $program): string
    {
        $file = tempnam(sys_get_temp_dir(), 'trusted-program-');
        file_put_contents($file, $program);

        try {
            return Process::timeout(10)->run([PHP_BINARY, $file])->output();
        } finally {
            unlink($file);
        }
    }
}
