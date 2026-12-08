<?php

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
