<?php

declare(strict_types=1);

namespace App\Enums;

enum AuditKind: string
{
    case Review = 'review';
    case AnswerKey = 'answer_key';
}
