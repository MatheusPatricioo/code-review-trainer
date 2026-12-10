<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Schedule;

// Progress reports (spec, section 8.2). The scheduler container runs `php artisan schedule:work`.
Schedule::command('reports:generate --period=weekly')->weeklyOn(1, '6:00');
Schedule::command('reports:generate --period=monthly')->monthlyOn(1, '6:00');

// Evaluation audit by the independent validator (spec, section 8.9).
Schedule::command('audit:evaluations --sample='.config('audit.scheduled_sample'))->weeklyOn(0, '6:00');

// Rejected content is kept a month (its reason helps to adjust the prompts), then deleted.
Schedule::command('content:prune-rejected')->weeklyOn(0, '5:00');
