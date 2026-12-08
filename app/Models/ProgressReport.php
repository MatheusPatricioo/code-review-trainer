<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ReportPeriod;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * A weekly or monthly progress report (spec 8.2 and 9.2).
 *
 * @property int $id
 * @property ReportPeriod $period
 * @property Carbon $period_start
 * @property Carbon $period_end
 * @property array<string, mixed> $numbers
 * @property array<string, string>|null $analysis
 * @property string|null $analysis_error
 * @property string|null $written_by
 * @property Carbon $created_at
 */
#[Fillable(['period', 'period_start', 'period_end', 'numbers', 'analysis', 'analysis_error', 'written_by'])]
class ProgressReport extends Model
{
    protected function casts(): array
    {
        return [
            'period' => ReportPeriod::class,
            'period_start' => 'datetime',
            'period_end' => 'datetime',
            'numbers' => 'array',
            'analysis' => 'array',
        ];
    }
}
