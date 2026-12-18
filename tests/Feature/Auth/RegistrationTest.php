<?php

use App\Models\User;
use Laravel\Fortify\Features;

beforeEach(function () {
    $this->skipUnlessFortifyHas(Features::registration());
});

test('registration screen can be rendered', function () {
    $response = $this->get(route('register'));

    $response->assertOk();
});

test('new users can register', function () {
    $response = $this->post(route('register.store'), [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(route('dashboard', absolute: false));
});

test('registration warns when the email is already registered, regardless of case', function () {
    User::factory()->create(['email' => 'taken@example.com']);

    $response = $this->from(route('register'))->post(route('register.store'), [
        'name' => 'Another User',
        'email' => 'Taken@Example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $response
        ->assertSessionHasErrors([
            'email' => 'This email is already registered. Please log in or use a different email.',
        ])
        ->assertRedirect(route('register'));

    $this->assertGuest();
    expect(User::count())->toBe(1);
});

test('new users can register with a 6-character password', function () {
    $response = $this->post(route('register.store'), [
        'name' => 'Six Char User',
        'email' => 'sixchar@example.com',
        'password' => 'abc123',
        'password_confirmation' => 'abc123',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(route('dashboard', absolute: false));
});

test('registration rejects passwords shorter than 6 characters', function () {
    $response = $this->post(route('register.store'), [
        'name' => 'Short Pass User',
        'email' => 'shortpass@example.com',
        'password' => 'abc12',
        'password_confirmation' => 'abc12',
    ]);

    $this->assertGuest();
    $response->assertSessionHasErrors('password');
});

test('new users can register with a multi-word display name and normalized spaces', function () {
    $response = $this->post(route('register.store'), [
        'name' => '  Mei   Lin  Chen  ',
        'email' => 'meilin@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(route('dashboard', absolute: false));

    expect(auth()->user()?->name)->toBe('Mei Lin Chen');
});

test('registration rejects a whitespace-only display name', function () {
    $response = $this->post(route('register.store'), [
        'name' => '   ',
        'email' => 'blankname@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $this->assertGuest();
    $response->assertSessionHasErrors('name');
});
