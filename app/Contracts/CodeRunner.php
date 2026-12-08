<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Data\CodeRunResult;

/**
 * Runs untrusted code away from the application: never on this machine or in the app container.
 */
interface CodeRunner
{
    /**
     * Runs a full PHP program (starting with <?php) and returns what it printed.
     */
    public function run(string $phpProgram): CodeRunResult;

    /**
     * Checks the syntax only (php -l), without running the code.
     */
    public function lint(string $phpCode): CodeRunResult;

    /**
     * Runs the PHPUnit test class against the solution, which is loaded before the tests.
     */
    public function runTests(string $solutionCode, string $testCode): CodeRunResult;
}
