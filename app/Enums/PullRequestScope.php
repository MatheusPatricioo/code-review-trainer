<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Where the pull request lives (spec 5.5): a standalone snippet or a change to the training codebase.
 */
enum PullRequestScope: string
{
    case Isolated = 'isolated';
    case TrainingCodebase = 'training_codebase';
}
