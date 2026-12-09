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
                'ai_fundamentals' => ['name' => 'Dev IA Iniciante', 'icon' => null],
                'ai_applied' => ['name' => 'Dev IA Aplicado', 'icon' => null],
                'ai_architecture' => ['name' => 'Arquiteto de IA', 'icon' => null],
            ],
            // Title text, emblem frame and glow, title border and XP bar. The rest of each theme's palette is in resources/css/app.css.
            'colors' => ['primary' => '#0b6b58', 'accent' => '#14b88f', 'border' => '#9fd8c8', 'bar' => '#0e8a6c'],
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
                // Feature 9: the RPG names of the AI track are left for later; the neutral names for now.
                'ai_fundamentals' => ['name' => 'Dev IA Iniciante', 'icon' => '🌱'],
                'ai_applied' => ['name' => 'Dev IA Aplicado', 'icon' => '⚔️'],
                'ai_architecture' => ['name' => 'Arquiteto de IA', 'icon' => '👑'],
            ],
            'colors' => ['primary' => '#e9c46a', 'accent' => '#e9c46a', 'border' => '#6b5626', 'bar' => '#e9c46a'],
        ],
    ],

];
