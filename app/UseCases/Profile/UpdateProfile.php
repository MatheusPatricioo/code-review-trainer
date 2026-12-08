<?php

declare(strict_types=1);

namespace App\UseCases\Profile;

use App\Repositories\UserProfileRepository;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * Saves the display name and the avatar. A new avatar replaces the old file; removing it deletes the file.
 */
final class UpdateProfile
{
    public function __construct(private readonly UserProfileRepository $profiles) {}

    public function execute(string $displayName, ?UploadedFile $avatar, bool $removeAvatar): void
    {
        $profile = $this->profiles->current();
        $avatarPath = $profile->avatar_path;

        if ($avatar !== null || $removeAvatar) {
            $this->deleteAvatar($avatarPath);
            $avatarPath = $avatar?->store((string) config('profile.avatar.directory'), 'local') ?: null;
        }

        $this->profiles->update($profile, trim($displayName), $avatarPath);
    }

    private function deleteAvatar(?string $path): void
    {
        if ($path !== null) {
            Storage::disk('local')->delete($path);
        }
    }
}
