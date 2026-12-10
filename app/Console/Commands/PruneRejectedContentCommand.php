<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\UseCases\Maintenance\PruneRejectedContent;
use Illuminate\Console\Command;

final class PruneRejectedContentCommand extends Command
{
    protected $signature = 'content:prune-rejected {--days=30 : Keep what was rejected more recently than this}';

    protected $description = 'Delete pull requests, exercises and challenges the validator rejected a while ago';

    public function handle(PruneRejectedContent $prune): int
    {
        $days = (int) $this->option('days');

        if ($days < 1) {
            $this->error('--days must be at least 1.');

            return self::FAILURE;
        }

        foreach ($prune->execute($days) as $kind => $deleted) {
            $this->line("Deleted {$deleted} rejected {$kind}.");
        }

        return self::SUCCESS;
    }
}
