<?php

declare(strict_types=1);

namespace App\Http\Controllers\Profile;

use App\Enums\Theme;
use App\Http\Controllers\Controller;
use App\Repositories\UserProfileRepository;
use App\UseCases\Profile\ChangeTheme;
use App\UseCases\Profile\UpdateProfile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Display name, avatar and theme (spec 8.6 and 8.7). The avatar stays on the private disk and is served from here.
 */
final class ProfileSettingsController extends Controller
{
    public function edit(UserProfileRepository $profiles): Response
    {
        $profile = $profiles->current();

        return Inertia::render('Profile/Edit', [
            'profile' => [
                'displayName' => $profile->display_name,
                'hasAvatar' => $profile->avatar_path !== null,
                'avatarUrl' => $profile->avatar_path === null ? null : route('profile.avatar'),
            ],
            'updateUrl' => route('profile.update'),
            'maxKilobytes' => (int) config('profile.avatar.max_kilobytes'),
        ]);
    }

    public function update(Request $request, UpdateProfile $updateProfile): RedirectResponse
    {
        $validated = $request->validate([
            'display_name' => ['required', 'string', 'max:60'],
            'avatar' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp,gif', 'max:'.(int) config('profile.avatar.max_kilobytes')],
            'remove_avatar' => ['nullable', 'boolean'],
        ]);

        $updateProfile->execute($validated['display_name'], $request->file('avatar'), (bool) ($validated['remove_avatar'] ?? false));

        return redirect()->route('profile.edit')->with('status', 'Perfil salvo.');
    }

    public function theme(Request $request, ChangeTheme $changeTheme): RedirectResponse
    {
        $validated = $request->validate(['theme' => ['required', Rule::enum(Theme::class)]]);

        $changeTheme->execute(Theme::from($validated['theme']));

        return back()->with('status', $validated['theme'] === Theme::Rpg->value ? 'Modo RPG ligado.' : 'Tema neutro ligado.');
    }

    public function avatar(UserProfileRepository $profiles): StreamedResponse
    {
        $path = $profiles->current()->avatar_path;

        abort_if($path === null || ! Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path);
    }
}
