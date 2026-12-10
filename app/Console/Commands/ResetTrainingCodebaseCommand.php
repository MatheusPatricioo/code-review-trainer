<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Infrastructure\TrainingCodebase\TrainingCodebaseFiles;
use App\Repositories\CodebaseChangeRepository;
use Illuminate\Console\Command;

final class ResetTrainingCodebaseCommand extends Command
{
    protected $signature = 'training-codebase:reset';

    protected $description = 'Put the training codebase back to its original state, dropping the applied pull requests';

    public function handle(TrainingCodebaseFiles $files, CodebaseChangeRepository $changes): int
    {
        $files->reset();
        // The records describe the working copy, which no longer has those changes.
        $changes->forgetAll();

        $this->info('The training codebase is back to its original state.');

        return self::SUCCESS;
    }
}
