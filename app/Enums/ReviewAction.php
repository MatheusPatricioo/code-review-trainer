<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * How I finish a review, like the GitHub buttons (spec, section 3.1).
 */
enum ReviewAction: string
{
    case ApproveAndMerge = 'approve_and_merge';
    case RequestChanges = 'request_changes';
    case Comment = 'comment';

    public function label(): string
    {
        return match ($this) {
            self::ApproveAndMerge => 'Approve and merge',
            self::RequestChanges => 'Request changes',
            self::Comment => 'Comment',
        };
    }
}
