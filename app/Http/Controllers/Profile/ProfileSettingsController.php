<?php

declare(strict_types=1);

namespace App\Http\Controllers\Profile;

use App\Http\Controllers\Controller;
use App\Repositories\UserProfileRepository;
use App\UseCases\Profile\UpdateProfile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Display name and avatar (spec 8.6). The avatar stays on the private disk and is served from here.
 */
final class ProfileSettingsController extends Controller
{
    public function edit(UserProfileRepository $profiles): View
    {
        return view('profile.edit', ['profile' => $profiles->current()]);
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

    public function avatar(UserProfileRepository $profiles): StreamedResponse
    {
        $path = $profiles->current()->avatar_path;

        abort_if($path === null || ! Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path);
    }
}
