<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Schedule;

// Progress reports (spec, section 8.2). The scheduler container runs `php artisan schedule:work`.
Schedule::command('reports:generate --period=weekly')->weeklyOn(1, '6:00');
Schedule::command('reports:generate --period=monthly')->monthlyOn(1, '6:00');
