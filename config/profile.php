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

];
