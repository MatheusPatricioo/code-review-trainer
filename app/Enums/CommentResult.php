<?php

declare(strict_types=1);

namespace App\Enums;

enum CommentResult: string
{
    case Found = 'found';
    case WrongExplanation = 'wrong_explanation';
    case Alternative = 'alternative';
    case FalsePositive = 'false_positive';

    public function label(): string
    {
        return match ($this) {
            self::Found => 'Problema encontrado',
            self::WrongExplanation => 'Linha certa, explicação errada',
            self::Alternative => 'Observação aceitável (não conta nem desconta)',
            self::FalsePositive => 'Falso positivo',
        };
    }
}
