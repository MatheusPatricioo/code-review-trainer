<?php

declare(strict_types=1);

namespace App\Enums;

use Carbon\CarbonImmutable;

/**
 * The periods of the progress report (spec, section 8.2). A report covers the period that ends when it is generated.
 */
enum ReportPeriod: string
{
    case Weekly = 'weekly';
    case Monthly = 'monthly';

    public function startFor(CarbonImmutable $end): CarbonImmutable
    {
        return match ($this) {
            self::Weekly => $end->subWeek(),
            self::Monthly => $end->subMonth(),
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Weekly => 'Semanal',
            self::Monthly => 'Mensal',
        };
    }
}
