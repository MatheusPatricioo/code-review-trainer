<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Why the placement rules decided what they did after a round (spec, section 4.4).
 */
enum PlacementOutcome: string
{
    case MostRight = 'most_right';
    case PartlyRight = 'partly_right';
    case MostWrong = 'most_wrong';
    case ReadingPassed = 'reading_passed';
    case ReadingFailed = 'reading_failed';
    // The AI track has no reading round: missing its first stage starts there.
    case FirstStageMissed = 'first_stage_missed';

    public function explanation(): string
    {
        return match ($this) {
            self::MostRight => 'acertou a maioria',
            self::PartlyRight => 'acertou parte: começa no início do nível, com a dificuldade mais leve',
            self::MostWrong => 'errou a maioria: vêm perguntas do nível abaixo',
            self::ReadingPassed => 'leu o código com segurança: começa no dev_1, com a dificuldade mais leve',
            self::ReadingFailed => 'errou também a leitura de código: começa pelo Modo Leitura',
            self::FirstStageMissed => 'errou a maioria na primeira etapa: começa nela, com a dificuldade mais leve',
        };
    }
}
