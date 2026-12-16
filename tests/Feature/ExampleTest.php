<?php

test('home redirects to dashboard', function () {
    $response = $this->get(route('home'));

    $response->assertRedirect(route('dashboard'));
});

test('layout uses C-Drama Gallery favicons and branding in all environments', function (string $environment) {
    app()->detectEnvironment(fn () => $environment);
    config(['app.name' => 'C-Drama Gallery']);

    $response = $this->get(route('login'));

    $response->assertOk();
    $response->assertSee('/favicon.ico', false);
    $response->assertSee('/favicon.png', false);
    $response->assertSee('/apple-touch-icon.png', false);
    $response->assertDontSee('/favicon-prod.svg', false);
    $response->assertSee('<meta name="application-name" content="C-Drama Gallery">', false);
    $response->assertSee('<title>C-Drama Gallery</title>', false);
})->with(['local', 'production']);

test('public favicon svg does not use Laravel default branding', function () {
    $svg = file_get_contents(public_path('favicon.svg'));

    expect($svg)->not->toBeFalse();
    expect($svg)->not->toContain('#FF2D20');
});
