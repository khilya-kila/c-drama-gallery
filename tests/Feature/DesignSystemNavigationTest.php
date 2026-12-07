<?php

use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('guests are redirected from C-Drama Gallery pages to login', function (string $routeName) {
    $response = $this->get(route($routeName));
    $response->assertRedirect(route('login'));
})->with([
    'dashboard',
    'library.index',
    'actors.index',
    'reviews.index',
    'scrapbook.index',
    'quotes-ost.index',
    'statistics.index',
]);

test('authenticated users can render C-Drama Gallery UI pages', function (string $routeName, string $component) {
    $user = User::factory()->create();
    $this->actingAs($user);

    $response = $this->get(route($routeName));

    $response->assertOk();
    $response->assertInertia(fn (Assert $page) => $page->component($component));
})->with([
    ['dashboard', 'Dashboard'],
    ['library.index', 'Library'],
    ['actors.index', 'Actors'],
    ['reviews.index', 'Reviews'],
    ['scrapbook.index', 'Scrapbook'],
    ['quotes-ost.index', 'QuotesOst'],
    ['statistics.index', 'Statistics'],
]);
