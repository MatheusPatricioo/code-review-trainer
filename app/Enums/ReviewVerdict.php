<?php

declare(strict_types=1);

namespace App\Enums;

enum ReviewVerdict: string
{
    case Approve = 'approve';
    case RequestChanges = 'request_changes';

    public function label(): string
    {
        return match ($this) {
            self::Approve => 'Aprovar',
            self::RequestChanges => 'Pedir mudanças',
        };
    }
}
