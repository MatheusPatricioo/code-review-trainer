<?php

declare(strict_types=1);

namespace App\Enums;

enum LevelExamStatus: string
{
    case InProgress = 'in_progress';
    case Passed = 'passed';
    case Failed = 'failed';
}
