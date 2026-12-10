<?php

declare(strict_types=1);

namespace App\UseCases\Profile;

use App\Enums\Theme;
use App\Repositories\UserProfileRepository;

/**
 * The "Tema" picker of the top bar (spec, section 8.7): the chosen theme stays saved in my profile.
 */
final class ChangeTheme
{
    public function __construct(private readonly UserProfileRepository $profiles) {}

    public function execute(Theme $theme): void
    {
        $this->profiles->changeTheme($this->profiles->current(), $theme);
    }
}
