<?php

use App\Models\Actor;
use App\Models\Drama;
use App\Models\Genre;
use App\Models\LibraryEntry;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

function createSearchFixture(User $user): array
{
    $xianxia = Genre::create(['name' => 'Xianxia', 'slug' => 'xianxia']);
    $romance = Genre::create(['name' => 'Romance', 'slug' => 'romance']);
    $modernGenre = Genre::create(['name' => 'Modern', 'slug' => 'modern']);
    $suspense = Genre::create(['name' => 'Suspense', 'slug' => 'suspense']);

    $baiLu = Actor::create([
        'name' => 'Bai Lu',
        'chinese_name' => '白鹿',
    ]);
    $zhaoLusi = Actor::create([
        'name' => 'Zhao Lusi',
        'chinese_name' => '赵露思',
    ]);

    $moon = Drama::create([
        'created_by_user_id' => $user->id,
        'english_title' => 'Till the End of the Moon',
        'original_title' => 'Chang Yue Jin Ming',
        'chinese_title' => '长月烬明',
        'release_year' => 2023,
        'setting' => 'Historical',
        'platform' => 'Youku',
        'total_episodes' => 40,
    ]);
    $moon->genres()->sync([$xianxia->id, $romance->id]);
    $moon->actors()->sync([
        $baiLu->id => ['character_name' => 'Li Susu', 'role_type' => 'lead'],
    ]);
    LibraryEntry::create([
        'user_id' => $user->id,
        'drama_id' => $moon->id,
        'status' => 'watching',
        'watched_episodes' => 26,
        'is_favorite' => true,
    ]);

    $fairy = Drama::create([
        'created_by_user_id' => $user->id,
        'english_title' => 'Love Between Fairy and Devil',
        'original_title' => 'Cang Lan Jue',
        'chinese_title' => '苍兰诀',
        'release_year' => 2022,
        'setting' => 'Historical',
        'platform' => 'iQIYI',
        'total_episodes' => 36,
    ]);
    $fairy->genres()->sync([$xianxia->id, $romance->id]);
    LibraryEntry::create([
        'user_id' => $user->id,
        'drama_id' => $fairy->id,
        'status' => 'completed',
        'watched_episodes' => 36,
        'is_favorite' => false,
    ]);

    $hiddenLove = Drama::create([
        'created_by_user_id' => $user->id,
        'english_title' => 'Hidden Love',
        'original_title' => 'Tou Tou Cang Bu Zhu',
        'chinese_title' => '偷偷藏不住',
        'release_year' => 2023,
        'setting' => 'Modern',
        'platform' => 'Netflix',
        'total_episodes' => 25,
    ]);
    $hiddenLove->genres()->sync([$modernGenre->id, $romance->id]);
    $hiddenLove->actors()->sync([
        $zhaoLusi->id => ['character_name' => 'Sang Zhi', 'role_type' => 'lead'],
    ]);
    LibraryEntry::create([
        'user_id' => $user->id,
        'drama_id' => $hiddenLove->id,
        'status' => 'watching',
        'watched_episodes' => 14,
        'is_favorite' => false,
    ]);

    $reset = Drama::create([
        'created_by_user_id' => $user->id,
        'english_title' => 'Reset',
        'original_title' => 'Kai Duan',
        'chinese_title' => '开端',
        'release_year' => 2022,
        'setting' => 'Modern',
        'platform' => 'Viki',
        'total_episodes' => 15,
    ]);
    $reset->genres()->sync([$modernGenre->id, $suspense->id]);
    LibraryEntry::create([
        'user_id' => $user->id,
        'drama_id' => $reset->id,
        'status' => 'completed',
        'watched_episodes' => 15,
        'is_favorite' => true,
    ]);

    return compact('moon', 'fairy', 'hiddenLove', 'reset', 'xianxia', 'romance');
}

test('search by English drama title and partial keyword works case-insensitively', function () {
    $user = User::factory()->create();
    $this->actingAs($user);
    createSearchFixture($user);

    $this->get(route('library.index', ['q' => '  till the END  ']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Library')
            ->has('dramas', 1)
            ->where('dramas.0.title', 'Till the End of the Moon')
        );
});

test('search by Chinese title and alternative original title works', function () {
    $user = User::factory()->create();
    $this->actingAs($user);
    createSearchFixture($user);

    $this->get(route('library.index', ['q' => '苍兰诀']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('dramas', 1)
            ->where('dramas.0.title', 'Love Between Fairy and Devil')
        );

    $this->get(route('library.index', ['q' => 'tou tou']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('dramas', 1)
            ->where('dramas.0.title', 'Hidden Love')
        );
});

test('search by actor name, Chinese actor name, and character name works', function () {
    $user = User::factory()->create();
    $this->actingAs($user);
    createSearchFixture($user);

    $this->get(route('library.index', ['q' => 'bai lu']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('dramas', 1)
            ->where('dramas.0.title', 'Till the End of the Moon')
        );

    $this->get(route('library.index', ['q' => '赵露思']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('dramas', 1)
            ->where('dramas.0.title', 'Hidden Love')
        );

    $this->get(route('library.index', ['q' => 'Li Susu']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('dramas', 1)
            ->where('dramas.0.title', 'Till the End of the Moon')
        );
});

test('search by genre including dynamically added genres works', function () {
    $user = User::factory()->create();
    $this->actingAs($user);
    $fixture = createSearchFixture($user);

    $customGenre = Genre::create(['name' => 'Time Loop', 'slug' => 'time-loop']);
    $fixture['reset']->genres()->attach($customGenre->id);

    $this->get(route('library.index', ['q' => 'time loop']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('dramas', 1)
            ->where('dramas.0.title', 'Reset')
        );
});

test('search by setting and platform works', function () {
    $user = User::factory()->create();
    $this->actingAs($user);
    createSearchFixture($user);

    $this->get(route('library.index', ['q' => 'modern']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('dramas', 2)
        );

    $this->get(route('library.index', ['q' => 'netflix']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('dramas', 1)
            ->where('dramas.0.title', 'Hidden Love')
        );

    // Dynamically created setting works in both search & setting filter
    $this->post(route('drama-settings.store'), ['name' => 'Kolosal'])->assertRedirect();
    $kolosalDrama = Drama::create([
        'created_by_user_id' => $user->id,
        'english_title' => 'Joy of Life',
        'setting' => 'Kolosal',
    ]);
    LibraryEntry::create([
        'user_id' => $user->id,
        'drama_id' => $kolosalDrama->id,
        'status' => 'watching',
    ]);

    $this->get(route('library.index', ['q' => 'kolosal', 'setting' => 'Kolosal']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('dramas', 1)
            ->where('dramas.0.title', 'Joy of Life')
        );
});

test('search combined with status, setting, multiple genres, year, platform, and favorites filters works together', function () {
    $user = User::factory()->create();
    $this->actingAs($user);
    createSearchFixture($user);

    // Search "Xianxia" + status "watching" -> only "Till the End of the Moon" (not "Love Between Fairy and Devil" which is completed)
    $this->get(route('library.index', [
        'q' => 'Xianxia',
        'status' => 'watching',
    ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('dramas', 1)
            ->where('dramas.0.title', 'Till the End of the Moon')
        );

    // Multiple genres + favorites + setting + year + platform
    $this->get(route('library.index', [
        'q' => 'Moon',
        'status' => 'watching',
        'setting' => 'Historical',
        'genres' => ['Xianxia', 'Romance'],
        'platform' => 'Youku',
        'year' => 2023,
        'favorites' => 1,
    ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('dramas', 1)
            ->where('dramas.0.title', 'Till the End of the Moon')
        );
});

test('empty search results return zero dramas and never expose unrelated dramas', function () {
    $user = User::factory()->create();
    $this->actingAs($user);
    createSearchFixture($user);

    $this->get(route('library.index', ['q' => 'nonexistent-keyword-xyz']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('dramas', 0)
            ->where('totalLibraryCount', 4)
        );
});

test('global JSON search endpoint searches user database records and opens drama detail page', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();
    $this->actingAs($user);
    $fixture = createSearchFixture($user);

    // Other user's private library drama must never appear in current user's search
    $otherDrama = Drama::create([
        'created_by_user_id' => $otherUser->id,
        'english_title' => 'Secret Other Drama',
        'setting' => 'Modern',
    ]);
    LibraryEntry::create([
        'user_id' => $otherUser->id,
        'drama_id' => $otherDrama->id,
        'status' => 'watching',
    ]);

    $response = $this->getJson(route('search.dramas', ['q' => 'Youku']));
    $response->assertOk()
        ->assertJsonCount(1, 'results')
        ->assertJsonPath('results.0.id', $fixture['moon']->id)
        ->assertJsonPath('results.0.title', 'Till the End of the Moon');

    $this->getJson(route('search.dramas', ['q' => 'Secret Other']))
        ->assertOk()
        ->assertJsonCount(0, 'results');

    // Clicking a search result opens the Drama Detail page
    $this->get(route('dramas.show', $fixture['moon']->id))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('dramas/Show')
            ->where('drama.title', 'Till the End of the Moon')
        );
});
