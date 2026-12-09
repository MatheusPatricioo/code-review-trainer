<?php

declare(strict_types=1);

/*
 * Profile and skill profile (spec, sections 8.6 and 8.7; feature 8 decisions in docs/PROGRESS.md).
 */
return [

    'default_display_name' => env('PROFILE_DEFAULT_DISPLAY_NAME', 'Reviewer'),

    // Avatar upload: kept on the local (private) disk and served by the profile controller.
    'avatar' => [
        'directory' => 'avatars',
        'max_kilobytes' => (int) env('PROFILE_AVATAR_MAX_KILOBYTES', 2048),
    ],

    /*
     * The 8 areas of the radar (spec, section 8.6), in the order of the octagon. Each area groups domains of the main
     * track; "fundamentals" also takes the reading mode results, and "ai" takes every domain of the AI track (feature 9).
     */
    'areas' => [
        'fundamentals' => ['label' => 'Fundamentos', 'domains' => ['fundamentals']],
        'code_design' => ['label' => 'Design de código', 'domains' => ['design', 'testing', 'api_http']],
        'architecture' => ['label' => 'Arquitetura', 'domains' => ['architecture']],
        'database' => ['label' => 'Banco de dados', 'domains' => ['database']],
        'security' => ['label' => 'Segurança', 'domains' => ['security']],
        'concurrency' => ['label' => 'Concorrência e filas', 'domains' => ['async_concurrency', 'performance']],
        'infra' => ['label' => 'Infra e CI/CD', 'domains' => ['infra_docker', 'ci_cd', 'observability']],
        // Every domain of the AI track (config/tracks/ai.php), see SkillArea::domains().
        'ai' => ['label' => 'IA', 'domains' => []],
    ],

    // Weights of the skill profile: a result loses half its weight every half_life_days; a level exam result weighs more.
    'skills' => [
        'recency_half_life_days' => (float) env('PROFILE_RECENCY_HALF_LIFE_DAYS', 30),
        'level_exam_weight' => (float) env('PROFILE_LEVEL_EXAM_WEIGHT', 2.0),
        // "Most improved" compares the current profile with the latest snapshot at least this many days old.
        'improvement_period_days' => (int) env('PROFILE_IMPROVEMENT_PERIOD_DAYS', 30),
    ],

];
