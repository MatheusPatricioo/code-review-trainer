<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Data\CodeRunResult;

interface CodeRunner
{
    /**
     * Runs a full PHP program (starting with <?php) in an isolated environment.
     */
    public function run(string $phpProgram): CodeRunResult;
}
