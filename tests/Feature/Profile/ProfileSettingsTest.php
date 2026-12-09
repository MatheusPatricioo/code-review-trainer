<?php

declare(strict_types=1);

namespace Tests\Feature\Profile;

use App\Enums\Theme;
use App\Models\UserProfile;
use App\Repositories\UserProfileRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class ProfileSettingsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        config(['profile.default_display_name' => 'Reviewer']);
    }

    public function test_the_first_profile_has_the_default_name_the_neutral_theme_and_no_avatar(): void
    {
        $profile = (new UserProfileRepository)->current();

        $this->assertSame(['Reviewer', Theme::Neutral, null], [$profile->display_name, $profile->theme, $profile->avatar_path]);
    }

    public function test_there_is_only_one_profile_record(): void
    {
        (new UserProfileRepository)->current();
        (new UserProfileRepository)->current();

        $this->assertSame(1, UserProfile::query()->count());
    }

    public function test_the_edit_page_shows_the_current_name(): void
    {
        $this->get(route('profile.edit'))->assertInertia(fn (AssertableInertia $page) => $page
            ->component('Profile/Edit')
            ->where('profile.displayName', 'Reviewer')
            ->where('profile.hasAvatar', false)
            ->etc());
    }

    public function test_saving_changes_the_display_name(): void
    {
        $this->put(route('profile.update'), ['display_name' => '  Matheus  '])->assertRedirect(route('profile.edit'));

        $this->assertSame('Matheus', (new UserProfileRepository)->current()->display_name);
    }

    public function test_the_display_name_is_required(): void
    {
        $this->put(route('profile.update'), ['display_name' => ''])->assertSessionHasErrors('display_name');
    }

    public function test_uploading_an_avatar_stores_the_file(): void
    {
        $this->put(route('profile.update'), ['display_name' => 'Matheus', 'avatar' => $this->image()]);

        Storage::disk('local')->assertExists((string) (new UserProfileRepository)->current()->avatar_path);
    }

    public function test_a_new_avatar_deletes_the_old_file(): void
    {
        $this->put(route('profile.update'), ['display_name' => 'Matheus', 'avatar' => $this->image()]);
        $oldPath = (string) (new UserProfileRepository)->current()->avatar_path;

        $this->put(route('profile.update'), ['display_name' => 'Matheus', 'avatar' => $this->image()]);

        Storage::disk('local')->assertMissing($oldPath);
    }

    public function test_removing_the_avatar_deletes_the_file(): void
    {
        $this->put(route('profile.update'), ['display_name' => 'Matheus', 'avatar' => $this->image()]);
        $path = (string) (new UserProfileRepository)->current()->avatar_path;

        $this->put(route('profile.update'), ['display_name' => 'Matheus', 'remove_avatar' => '1']);

        Storage::disk('local')->assertMissing($path);
        $this->assertNull((new UserProfileRepository)->current()->avatar_path);
    }

    public function test_saving_without_a_new_avatar_keeps_the_current_one(): void
    {
        $this->put(route('profile.update'), ['display_name' => 'Matheus', 'avatar' => $this->image()]);
        $path = (new UserProfileRepository)->current()->avatar_path;

        $this->put(route('profile.update'), ['display_name' => 'Matt']);

        $this->assertSame($path, (new UserProfileRepository)->current()->avatar_path);
    }

    public function test_a_file_that_is_not_an_image_is_refused(): void
    {
        $this->put(route('profile.update'), ['display_name' => 'Matheus', 'avatar' => UploadedFile::fake()->create('notes.txt', 1, 'text/plain')])
            ->assertSessionHasErrors('avatar');
    }

    public function test_the_avatar_is_served(): void
    {
        $this->put(route('profile.update'), ['display_name' => 'Matheus', 'avatar' => $this->image()]);

        $this->get(route('profile.avatar'))->assertOk();
    }

    public function test_without_an_avatar_the_avatar_route_is_not_found(): void
    {
        $this->get(route('profile.avatar'))->assertNotFound();
    }

    private function image(): UploadedFile
    {
        return UploadedFile::fake()->create('avatar.png', 10, 'image/png');
    }
}
