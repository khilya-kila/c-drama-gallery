<?php

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

test('profile page is displayed', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->get(route('profile.edit'));

    $response->assertOk();
});

test('profile information can be updated', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->patch(route('profile.update'), [
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('profile.edit'));

    $user->refresh();

    expect($user->name)->toBe('Test User');
    expect($user->email)->toBe('test@example.com');
    expect($user->email_verified_at)->toBeNull();
});

test('email is stored in lowercase so the user can still log in', function () {
    $user = User::factory()->create();

    $this
        ->actingAs($user)
        ->patch(route('profile.update'), [
            'name' => 'Test User',
            'email' => 'Test@Example.com',
        ])
        ->assertSessionHasNoErrors();

    expect($user->refresh()->email)->toBe('test@example.com');

    $this->post(route('logout'));

    $this->post(route('login.store'), [
        'email' => 'Test@Example.com',
        'password' => 'password',
    ]);

    $this->assertAuthenticatedAs($user);
});

test('email must be unique regardless of case', function () {
    User::factory()->create(['email' => 'taken@example.com']);

    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->from(route('profile.edit'))
        ->patch(route('profile.update'), [
            'name' => 'Test User',
            'email' => 'Taken@Example.com',
        ]);

    $response
        ->assertSessionHasErrors('email')
        ->assertRedirect(route('profile.edit'));
});

test('email verification status is unchanged when the email address is unchanged', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->patch(route('profile.update'), [
            'name' => 'Test User',
            'email' => $user->email,
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('profile.edit'));

    expect($user->refresh()->email_verified_at)->not->toBeNull();
});

test('user can delete their account', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->delete(route('profile.destroy'), [
            'password' => 'password',
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('home'));

    $this->assertGuest();
    expect($user->fresh())->toBeNull();
});

test('correct password must be provided to delete account', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->from(route('profile.edit'))
        ->delete(route('profile.destroy'), [
            'password' => 'wrong-password',
        ]);

    $response
        ->assertSessionHasErrors('password')
        ->assertRedirect(route('profile.edit'));

    expect($user->fresh())->not->toBeNull();
});

test('profile display name supports multiple words and normalizes extra spaces', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->patch(route('profile.update'), [
            'name' => '  Kila   Putri  Rahmawati  ',
            'email' => $user->email,
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('profile.edit'));

    expect($user->refresh()->name)->toBe('Kila Putri Rahmawati');
});

test('profile update rejects a whitespace-only display name', function () {
    $user = User::factory()->create(['name' => 'Mei Lin']);

    $response = $this
        ->actingAs($user)
        ->from(route('profile.edit'))
        ->patch(route('profile.update'), [
            'name' => '   ',
            'email' => $user->email,
        ]);

    $response
        ->assertSessionHasErrors('name')
        ->assertRedirect(route('profile.edit'));

    expect($user->refresh()->name)->toBe('Mei Lin');
});

test('user can update and clear personal description', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->patch(route('profile.update'), [
            'name' => $user->name,
            'email' => $user->email,
            'bio' => '  Curating cozy historical C-dramas and rainy night OSTs.  ',
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('profile.edit'));

    expect($user->refresh()->bio)->toBe('Curating cozy historical C-dramas and rainy night OSTs.');

    $this
        ->actingAs($user)
        ->patch(route('profile.update'), [
            'name' => $user->name,
            'email' => $user->email,
            'bio' => '   ',
        ])
        ->assertSessionHasNoErrors();

    expect($user->refresh()->bio)->toBeNull();
});

test('user can upload, reframe, and remove profile avatar', function () {
    Storage::fake('public');

    $user = User::factory()->create();
    $avatar = UploadedFile::fake()->image('profile-photo.jpg', 600, 800);

    $this
        ->actingAs($user)
        ->patch(route('profile.update'), [
            'name' => $user->name,
            'email' => $user->email,
            'avatar' => $avatar,
            'avatar_position' => ['x' => 35.5, 'y' => 22, 'zoom' => 1.75],
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('profile.edit'));

    $user->refresh();
    $storedPath = $user->avatar_path;

    expect($storedPath)->not->toBeNull();
    Storage::disk('public')->assertExists($storedPath);
    expect($user->avatarPosition())->toBe(['x' => 35.5, 'y' => 22.0, 'zoom' => 1.75]);

    // Update framing position without re-uploading avatar
    $this
        ->actingAs($user)
        ->patch(route('profile.update'), [
            'name' => $user->name,
            'email' => $user->email,
            'avatar_position' => ['x' => 58, 'y' => 41.25, 'zoom' => 2.25],
        ])
        ->assertSessionHasNoErrors();

    $user->refresh();
    expect($user->avatar_path)->toBe($storedPath);
    expect($user->avatarPosition())->toBe(['x' => 58.0, 'y' => 41.25, 'zoom' => 2.25]);

    // Shared Inertia auth user exposes avatar URL and normalized position
    $this->actingAs($user)
        ->get(route('profile.edit'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('auth.user.avatar', '/storage/'.$storedPath)
            ->where('auth.user.avatar_position', ['x' => 58, 'y' => 41.25, 'zoom' => 2.25])
        );

    // Invalid framing position fails validation
    $this
        ->actingAs($user)
        ->from(route('profile.edit'))
        ->patch(route('profile.update'), [
            'name' => $user->name,
            'email' => $user->email,
            'avatar_position' => ['x' => 150, 'y' => -10, 'zoom' => 5],
        ])
        ->assertSessionHasErrors([
            'avatar_position.x',
            'avatar_position.y',
            'avatar_position.zoom',
        ]);

    // Removing avatar deletes stored file and resets framing
    $this
        ->actingAs($user)
        ->patch(route('profile.update'), [
            'name' => $user->name,
            'email' => $user->email,
            'remove_avatar' => true,
        ])
        ->assertSessionHasNoErrors();

    $user->refresh();
    expect($user->avatar_path)->toBeNull();
    expect($user->avatar_position)->toBeNull();
    Storage::disk('public')->assertMissing($storedPath);
});

test('user can set a profile avatar from a validated image url', function () {
    $user = User::factory()->create();

    $this
        ->actingAs($user)
        ->patch(route('profile.update'), [
            'name' => $user->name,
            'email' => $user->email,
            'avatar_url' => ' https://images.example.com/profile.jpg ',
        ])
        ->assertSessionHasNoErrors();

    expect($user->refresh()->avatar_path)->toBe('https://images.example.com/profile.jpg');

    $this
        ->actingAs($user)
        ->from(route('profile.edit'))
        ->patch(route('profile.update'), [
            'name' => $user->name,
            'email' => $user->email,
            'avatar_url' => 'javascript:alert(1)',
        ])
        ->assertSessionHasErrors('avatar_url');

    expect($user->refresh()->avatar_path)->toBe('https://images.example.com/profile.jpg');
});
