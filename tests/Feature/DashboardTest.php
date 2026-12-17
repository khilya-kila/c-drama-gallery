<?php

use App\Models\Drama;
use App\Models\LibraryEntry;
use App\Models\User;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;

test('guests are redirected to the login page', function () {
    $response = $this->get(route('dashboard'));
    $response->assertRedirect(route('login'));
});

test('authenticated users can visit the dashboard', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $response = $this->get(route('dashboard'));
    $response->assertOk();
});

test('dashboard shares the full multi-word user display name', function () {
    $user = User::factory()->create(['name' => 'Mei Lin Chen']);
    $this->actingAs($user);

    $response = $this->get(route('dashboard'));

    $response->assertOk();
    $response->assertInertia(fn (Assert $page) => $page
        ->component('Dashboard')
        ->where('auth.user.name', 'Mei Lin Chen')
    );
});

test('dashboard shares personal description and handles empty bio gracefully', function () {
    $user = User::factory()->create([
        'bio' => 'Watching xianxia every weekend.',
    ]);
    $this->actingAs($user);

    $this->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard')
            ->where('auth.user.bio', 'Watching xianxia every weekend.')
        );

    $user->update(['bio' => null]);

    $this->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard')
            ->where('auth.user.bio', null)
        );
});

test('dashboard returns null drama of the day when collection is empty', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $this->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard')
            ->where('dramaOfTheDay', null)
        );
});

test('dashboard picks drama of the day from user collection and rotates daily', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();

    $userDramaIds = [];
    foreach (['Love Like the Galaxy', 'The Untamed', 'Story of Kunning Palace', 'Hidden Love', 'Joy of Life'] as $index => $title) {
        $drama = Drama::create([
            'created_by_user_id' => $user->id,
            'english_title' => $title,
            'release_year' => 2019 + $index,
            'total_episodes' => 30 + $index,
            'setting' => 'Historical',
        ]);

        LibraryEntry::create([
            'user_id' => $user->id,
            'drama_id' => $drama->id,
            'status' => 'completed',
            'watched_episodes' => 30 + $index,
        ]);

        $userDramaIds[] = $drama->id;
    }

    $otherDrama = Drama::create([
        'created_by_user_id' => $otherUser->id,
        'english_title' => 'Other User Exclusive Drama',
        'setting' => 'Modern',
    ]);
    LibraryEntry::create([
        'user_id' => $otherUser->id,
        'drama_id' => $otherDrama->id,
        'status' => 'watching',
    ]);

    $this->actingAs($user);

    $seenIds = [];
    for ($day = 1; $day <= 10; $day++) {
        Carbon::setTestNow(Carbon::create(2026, 12, $day, 10, 0, 0));

        $firstPick = null;
        $this->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(function (Assert $page) use (&$firstPick, $userDramaIds, $otherDrama) {
                $page->component('Dashboard')
                    ->where('dramaOfTheDay.id', function (int $id) use (&$firstPick, $userDramaIds, $otherDrama) {
                        $firstPick = $id;

                        return in_array($id, $userDramaIds, true) && $id !== $otherDrama->id;
                    });
            });

        // Consistent across reloads on the same day
        $this->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('dramaOfTheDay.id', $firstPick)
            );

        $seenIds[] = $firstPick;
    }

    Carbon::setTestNow();

    expect(array_unique($seenIds))->not->toHaveCount(1);
});

test('dashboard banner spotlights pick randomly from user artwork dramas and rotate daily', function () {
    $user = User::factory()->create();

    $artworkDramaIds = [];
    foreach (['Fangs of Fortune', 'Moonlight Mystique', 'Blossom', 'Love Game in Eastern Fantasy', 'The Double'] as $index => $title) {
        $drama = Drama::create([
            'created_by_user_id' => $user->id,
            'english_title' => $title,
            'banner_path' => "banners/drama-{$index}.jpg",
            'setting' => 'Historical',
        ]);

        LibraryEntry::create([
            'user_id' => $user->id,
            'drama_id' => $drama->id,
            'status' => 'completed',
        ]);

        $artworkDramaIds[] = $drama->id;
    }

    $this->actingAs($user);

    $dailyOrders = [];
    for ($day = 1; $day <= 10; $day++) {
        Carbon::setTestNow(Carbon::create(2026, 12, $day, 10, 0, 0));

        $firstPick = null;
        $this->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(function (Assert $page) use (&$firstPick, $artworkDramaIds) {
                $page->component('Dashboard')
                    ->has('spotlights', 3)
                    ->where('spotlights', function ($spotlights) use (&$firstPick, $artworkDramaIds) {
                        $ids = collect($spotlights)->pluck('id')->all();
                        $firstPick = $ids;

                        return collect($ids)->every(fn (int $id) => in_array($id, $artworkDramaIds, true));
                    });
            });

        // Consistent across reloads on the same day
        $this->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('spotlights.0.id', $firstPick[0])
                ->where('spotlights.1.id', $firstPick[1])
                ->where('spotlights.2.id', $firstPick[2])
            );

        $dailyOrders[] = implode(',', $firstPick);
    }

    Carbon::setTestNow();

    expect(array_unique($dailyOrders))->not->toHaveCount(1);
});
