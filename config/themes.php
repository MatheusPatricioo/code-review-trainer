<?php

declare(strict_types=1);

/*
 * Visual themes (spec, section 8.7): the titles of each position in the track and the colors. A new theme is a new
 * entry here (and a case in App\Enums\Theme). Only original names and art: nothing from anime, games or other works.
 */
return [

    // Inside dev_1 and dev_2, this difficulty and above count as the "end" of the level (difficulty goes from 1 to 5).
    'late_from_difficulty' => (int) env('THEMES_LATE_FROM_DIFFICULTY', 4),

    'themes' => [
        'neutral' => [
            'label' => 'Neutro',
            'titles' => [
                'reading' => ['name' => 'Iniciante', 'icon' => null],
                'dev_1_early' => ['name' => 'Estagiário', 'icon' => null],
                'dev_1_late' => ['name' => 'Júnior', 'icon' => null],
                'dev_2_early' => ['name' => 'Pleno', 'icon' => null],
                'dev_2_late' => ['name' => 'Sênior', 'icon' => null],
                'dev_3' => ['name' => 'Especialista', 'icon' => null],
            ],
            'colors' => ['primary' => '#1f883d', 'accent' => '#0969da', 'border' => '#d0d7de', 'bar' => '#1f883d'],
        ],
        'rpg' => [
            'label' => 'Modo RPG',
            'titles' => [
                'reading' => ['name' => 'Novato', 'icon' => '🌱'],
                'dev_1_early' => ['name' => 'Aprendiz', 'icon' => '📜'],
                'dev_1_late' => ['name' => 'Escudeiro', 'icon' => '🛡️'],
                'dev_2_early' => ['name' => 'Guerreiro', 'icon' => '⚔️'],
                'dev_2_late' => ['name' => 'Mestre', 'icon' => '🏅'],
                'dev_3' => ['name' => 'Lendário', 'icon' => '👑'],
            ],
            'colors' => ['primary' => '#8250df', 'accent' => '#bf8700', 'border' => '#bf8700', 'bar' => '#bf8700'],
        ],
    ],

];
