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
            'label' => 'Padrão',
            'titles' => [
                'reading' => ['name' => 'Iniciante', 'icon' => null],
                'dev_1_early' => ['name' => 'Estagiário', 'icon' => null],
                'dev_1_late' => ['name' => 'Júnior', 'icon' => null],
                'dev_2_early' => ['name' => 'Pleno', 'icon' => null],
                'dev_2_late' => ['name' => 'Sênior', 'icon' => null],
                'dev_3' => ['name' => 'Especialista', 'icon' => null],
                'ai_fundamentals' => ['name' => 'Dev IA Iniciante', 'icon' => null],
                'ai_applied' => ['name' => 'Dev IA Aplicado', 'icon' => null],
                'ai_architecture' => ['name' => 'Arquiteto de IA', 'icon' => null],
            ],
            // Title text, emblem frame and glow, title border and XP bar. The rest of each theme's palette is in resources/css/app.css.
            'colors' => ['primary' => '#1d1d1b', 'accent' => '#1d1d1b', 'border' => '#c9c6bc', 'bar' => '#1d1d1b'],
        ],
        'rpg' => [
            'label' => 'RPG',
            'titles' => [
                'reading' => ['name' => 'Novato', 'icon' => '🌱'],
                'dev_1_early' => ['name' => 'Aprendiz', 'icon' => '📜'],
                'dev_1_late' => ['name' => 'Escudeiro', 'icon' => '🛡️'],
                'dev_2_early' => ['name' => 'Guerreiro', 'icon' => '⚔️'],
                'dev_2_late' => ['name' => 'Mestre', 'icon' => '🏅'],
                'dev_3' => ['name' => 'Lendário', 'icon' => '👑'],
                // Feature 9: the RPG names of the AI track are left for later; the neutral names for now.
                'ai_fundamentals' => ['name' => 'Dev IA Iniciante', 'icon' => '🌱'],
                'ai_applied' => ['name' => 'Dev IA Aplicado', 'icon' => '⚔️'],
                'ai_architecture' => ['name' => 'Arquiteto de IA', 'icon' => '👑'],
            ],
            'colors' => ['primary' => '#f2c14e', 'accent' => '#f2c14e', 'border' => '#f3e9d2', 'bar' => '#f2c14e'],
        ],
        // Terminal-green theme (10/12/2026). Original names, like the other themes.
        'matrix' => [
            'label' => 'Matrix',
            'titles' => [
                'reading' => ['name' => 'Sinal', 'icon' => null],
                'dev_1_early' => ['name' => 'Operador', 'icon' => null],
                'dev_1_late' => ['name' => 'Decodificador', 'icon' => null],
                'dev_2_early' => ['name' => 'Intruso', 'icon' => null],
                'dev_2_late' => ['name' => 'Root', 'icon' => null],
                'dev_3' => ['name' => 'Kernel', 'icon' => null],
                'ai_fundamentals' => ['name' => 'Dev IA Iniciante', 'icon' => null],
                'ai_applied' => ['name' => 'Dev IA Aplicado', 'icon' => null],
                'ai_architecture' => ['name' => 'Arquiteto de IA', 'icon' => null],
            ],
            'colors' => ['primary' => '#39ff7a', 'accent' => '#39ff7a', 'border' => '#1f5a2e', 'bar' => '#39ff7a'],
        ],
    ],

];
