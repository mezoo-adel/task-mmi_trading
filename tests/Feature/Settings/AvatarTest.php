<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

function jpegBytes(int $width = 100, int $height = 100): string
{
    $image = imagecreatetruecolor($width, $height);
    ob_start();
    imagejpeg($image);
    $bytes = ob_get_clean();
    unset($image);

    return $bytes;
}

test('guests cannot upload or view avatars', function () {
    $this->post('/settings/profile/avatar')->assertRedirect('/login');
    $this->get('/settings/profile/avatar')->assertRedirect('/login');
});

test('a php file renamed to jpg is rejected', function () {
    Storage::fake('avatars');
    $user = User::factory()->create();

    $file = new UploadedFile(
        dirname(__DIR__, 2).'/Fixtures/fake-avatar.jpg',
        'fake-avatar.jpg',
        'image/jpeg',
        null,
        true,
    );

    $this->actingAs($user)
        ->from('/settings/profile')
        ->post('/settings/profile/avatar', ['avatar' => $file])
        ->assertSessionHasErrors('avatar');

    expect(Storage::disk('avatars')->allFiles())->toBeEmpty()
        ->and($user->fresh()->avatar_path)->toBeNull();
});

test('an image that is too small is rejected', function () {
    Storage::fake('avatars');
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post('/settings/profile/avatar', [
            'avatar' => UploadedFile::fake()->createWithContent('tiny.jpg', jpegBytes(10, 10)),
        ])
        ->assertSessionHasErrors('avatar');

    expect(Storage::disk('avatars')->allFiles())->toBeEmpty()
        ->and($user->fresh()->avatar_path)->toBeNull();
});

test('a real raster with trailing data is re-encoded before storage', function () {
    Storage::fake('avatars');
    $user = User::factory()->create();

    $payload = jpegBytes()."\n<?php trailing-junk-marker ?>";

    $this->actingAs($user)
        ->post('/settings/profile/avatar', [
            'avatar' => UploadedFile::fake()->createWithContent('photo.jpg', $payload),
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('profile.edit'));

    $path = $user->fresh()->avatar_path;
    expect($path)->not->toBeNull();

    $stored = Storage::disk('avatars')->get($path);
    expect($stored)->not->toBe($payload)
        ->and($stored)->toContain("\xFF\xD8")
        ->and($stored)->not->toContain('trailing-junk-marker')
        ->and(getimagesizefromstring($stored))->not->toBeFalse();
});

test('a stored avatar is served privately with safe headers', function () {
    Storage::fake('avatars');
    $user = User::factory()->create();

    $this->actingAs($user)->post('/settings/profile/avatar', [
        'avatar' => UploadedFile::fake()->createWithContent('photo.jpg', jpegBytes()),
    ]);

    $this->actingAs($user->fresh())
        ->get('/settings/profile/avatar')
        ->assertOk()
        ->assertHeader('Content-Type', 'image/jpeg')
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('Cache-Control', 'no-store, private');
});

test('the avatar route returns 404 without an avatar and does not leak other accounts', function () {
    Storage::fake('avatars');
    $owner = User::factory()->create();
    $other = User::factory()->create();

    $this->actingAs($owner)->post('/settings/profile/avatar', [
        'avatar' => UploadedFile::fake()->createWithContent('photo.jpg', jpegBytes()),
    ]);

    $this->actingAs($other)->get('/settings/profile/avatar')->assertNotFound();
    $this->actingAs(User::factory()->create())->get('/settings/profile/avatar')->assertNotFound();
});

test('replacing an avatar removes the previous file', function () {
    Storage::fake('avatars');
    $user = User::factory()->create();

    $this->actingAs($user)->post('/settings/profile/avatar', [
        'avatar' => UploadedFile::fake()->createWithContent('one.jpg', jpegBytes()),
    ]);
    $first = $user->fresh()->avatar_path;

    $this->actingAs($user)->post('/settings/profile/avatar', [
        'avatar' => UploadedFile::fake()->createWithContent('two.jpg', jpegBytes()),
    ]);
    $second = $user->fresh()->avatar_path;

    expect($second)->not->toBe($first)
        ->and(Storage::disk('avatars')->exists($first))->toBeFalse()
        ->and(Storage::disk('avatars')->exists($second))->toBeTrue();
});

test('deleting the account removes the stored avatar', function () {
    Storage::fake('avatars');
    $user = User::factory()->create();

    $this->actingAs($user)->post('/settings/profile/avatar', [
        'avatar' => UploadedFile::fake()->createWithContent('photo.jpg', jpegBytes()),
    ]);
    $path = $user->fresh()->avatar_path;

    $this->actingAs($user)->delete('/settings/profile')->assertRedirect('/');

    expect(Storage::disk('avatars')->exists($path))->toBeFalse()
        ->and($user->fresh())->toBeNull();
});

test('auth user avatar prefers the stored avatar and falls back to https workos url', function () {
    Storage::fake('avatars');
    $user = User::factory()->create(['avatar' => 'https://workoscdn.example.com/pic.png']);

    $this->actingAs($user)
        ->get('/dashboard')
        ->assertInertia(fn (Assert $page) => $page
            ->where('auth.user.avatar', 'https://workoscdn.example.com/pic.png')
        );

    $this->actingAs($user)->post('/settings/profile/avatar', [
        'avatar' => UploadedFile::fake()->createWithContent('photo.jpg', jpegBytes()),
    ]);

    $this->actingAs($user->fresh())
        ->get('/dashboard')
        ->assertInertia(fn (Assert $page) => $page
            ->where('auth.user.avatar', fn (string $avatar) => str_starts_with($avatar, '/settings/profile/avatar?v='))
        );

    expect($user->fresh()->avatar)->toBe('https://workoscdn.example.com/pic.png');
});

test('avatar url changes on replacement within the same second and never exposes the storage path', function () {
    Storage::fake('avatars');
    $this->freezeTime();

    $user = User::factory()->create(['avatar' => '']);

    $this->actingAs($user)->post('/settings/profile/avatar', [
        'avatar' => UploadedFile::fake()->createWithContent('one.jpg', jpegBytes()),
    ]);
    $firstPath = (string) $user->fresh()->avatar_path;
    $firstUrl = '/settings/profile/avatar?v='.substr(hash('sha256', $firstPath), 0, 16);

    $this->actingAs($user->fresh())
        ->get('/dashboard')
        ->assertInertia(fn (Assert $page) => $page->where('auth.user.avatar', $firstUrl));

    $this->actingAs($user->fresh())->post('/settings/profile/avatar', [
        'avatar' => UploadedFile::fake()->createWithContent('two.jpg', jpegBytes()),
    ]);
    $secondPath = (string) $user->fresh()->avatar_path;
    $secondUrl = '/settings/profile/avatar?v='.substr(hash('sha256', $secondPath), 0, 16);

    expect($secondPath)->not->toBe($firstPath)
        ->and($secondUrl)->not->toBe($firstUrl)
        ->and($firstUrl)->not->toContain($firstPath)
        ->and($secondUrl)->not->toContain($secondPath);

    $this->actingAs($user->fresh())
        ->get('/dashboard')
        ->assertInertia(fn (Assert $page) => $page->where('auth.user.avatar', $secondUrl));
});

test('auth user avatar is null when no image is available', function () {
    $user = User::factory()->create(['avatar' => '']);

    $this->actingAs($user)
        ->get('/dashboard')
        ->assertInertia(fn (Assert $page) => $page
            ->where('auth.user.avatar', null)
        );
});
