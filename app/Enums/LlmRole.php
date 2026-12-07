<?php

declare(strict_types=1);

namespace App\Enums;

enum LlmRole: string
{
    case Generator = 'generator';
    case Validator = 'validator';
}
