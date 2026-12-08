<?php

declare(strict_types=1);

namespace App\Enums;

enum PullRequestStatus: string
{
    // Generated, waiting for the independent validator.
    case Validating = 'validating';
    // Validated: can be used for training.
    case Ready = 'ready';
    // The validator did not agree with the answer key.
    case Rejected = 'rejected';
}
