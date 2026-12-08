<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\ReportPeriod;
use App\UseCases\Progress\GenerateProgressReport;
use Illuminate\Console\Command;

final class GenerateProgressReportCommand extends Command
{
    protected $signature = 'reports:generate {--period=weekly : weekly or monthly}';

    protected $description = 'Generate the progress report of the period that ends now; the queue worker writes the analysis';

    public function handle(GenerateProgressReport $generateProgressReport): int
    {
        $period = ReportPeriod::tryFrom((string) $this->option('period'));

        if ($period === null) {
            $this->error("Unknown period \"{$this->option('period')}\". Use weekly or monthly.");

            return self::FAILURE;
        }

        $report = $generateProgressReport->execute($period);

        $this->info("Report {$report->id} generated ({$period->value}, {$report->period_start->toDateString()} to {$report->period_end->toDateString()}).");

        return self::SUCCESS;
    }
}
