<?php

use App\Models\Actor;
use App\Models\Drama;
use App\Models\DramaSetting;
use App\Models\Genre;
use App\Models\LibraryEntry;
use App\Models\Platform;
use App\Models\Review;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

test('user can create, update, favorite, track progress, view detail, and delete a drama with uploads', function () {
    Storage::fake('public');

    $user = User::factory()->create();
    $this->actingAs($user);

    $romance = Genre::create(['name' => 'Romance', 'slug' => 'romance']);
    $wuxia = Genre::create(['name' => 'Wuxia', 'slug' => 'wuxia']);
    $actor = Actor::create(['name' => 'Cheng Yi', 'chinese_name' => '成毅']);

    $poster = UploadedFile::fake()->image('poster.jpg', 300, 400);
    $banner = UploadedFile::fake()->image('banner.jpg', 800, 300);

    $this->post(route('dramas.store'), [
        'english_title' => 'Mysterious Lotus Casebook',
        'original_title' => 'Lian Hua Lou',
        'chinese_title' => '莲花楼',
        'poster' => $poster,
        'banner' => $banner,
        'synopsis' => 'A wandering physician solves martial arts mysteries.',
        'release_year' => 2023,
        'setting' => 'Historical',
        'director' => 'Guo Hu',
        'platform' => 'iQIYI',
        'total_episodes' => 40,
        'status' => 'watching',
        'watched_episodes' => 10,
        'is_favorite' => true,
        'personal_notes' => 'Brilliant mystery chemistry.',
        'genre_ids' => [$romance->id, $wuxia->id],
        'cast' => [
            ['actor_id' => $actor->id, 'character_name' => 'Li Lianhua', 'role_type' => 'lead'],
        ],
    ])->assertRedirect();

    $drama = Drama::where('english_title', 'Mysterious Lotus Casebook')->firstOrFail();
    expect($drama->genres)->toHaveCount(2);
    expect($drama->actors)->toHaveCount(1);
    Storage::disk('public')->assertExists($drama->poster_path);
    Storage::disk('public')->assertExists($drama->banner_path);

    // Detail page renders all data
    $this->get(route('dramas.show', $drama))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('dramas/Show')
            ->where('drama.title', 'Mysterious Lotus Casebook')
            ->where('drama.director', 'Guo Hu')
            ->has('drama.cast', 1)
            ->has('drama.genres', 2)
        );

    // Increment progress persists
    $this->patch(route('library.progress', $drama))->assertRedirect();
    expect(LibraryEntry::where('drama_id', $drama->id)->first()->watched_episodes)->toBe(11);

    // Update drama
    $this->put(route('dramas.update', $drama), [
        'english_title' => 'Mysterious Lotus Casebook',
        'setting' => 'Historical',
        'status' => 'completed',
        'total_episodes' => 40,
        'is_favorite' => false,
        'genre_ids' => [$wuxia->id],
        'cast' => [],
    ])->assertRedirect();

    $entry = LibraryEntry::where('drama_id', $drama->id)->first();
    expect($entry->status)->toBe('completed');
    expect($entry->watched_episodes)->toBe(40);
    expect($entry->is_favorite)->toBeFalse();

    // Delete drama
    $this->delete(route('dramas.destroy', $drama))->assertRedirect(route('library.index'));
    expect(Drama::find($drama->id))->toBeNull();
});

test('drama poster and banner accept http image urls', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $this->post(route('dramas.store'), [
        'english_title' => 'The Moonlit Detective',
        'status' => 'plan_to_watch',
        'poster_url' => ' https://images.example.com/poster.jpg ',
        'banner_url' => 'https://images.example.com/banner.jpg',
    ])->assertSessionHasNoErrors();

    $drama = Drama::where('english_title', 'The Moonlit Detective')->firstOrFail();
    expect($drama->poster_path)->toBe('https://images.example.com/poster.jpg');
    expect($drama->banner_path)->toBe('https://images.example.com/banner.jpg');

    $this->put(route('dramas.update', $drama), [
        'english_title' => $drama->english_title,
        'status' => 'plan_to_watch',
        'poster_url' => 'javascript:alert(1)',
    ])->assertSessionHasErrors('poster_url');

    $this->put(route('dramas.update', $drama), [
        'english_title' => $drama->english_title,
        'status' => 'plan_to_watch',
        'poster_url' => 'https://images.example.com/updated-poster.jpg',
    ])->assertSessionHasNoErrors();

    expect($drama->fresh()->poster_path)->toBe('https://images.example.com/updated-poster.jpg');
    expect($drama->fresh()->banner_path)->toBe('https://images.example.com/banner.jpg');
});

test('genre CRUD prevents duplicates and warns before deleting genres in use', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $this->post(route('genres.store'), ['name' => 'Xianxia'])->assertRedirect();
    expect(Genre::where('name', 'Xianxia')->exists())->toBeTrue();

    // Duplicate case-insensitive rejected
    $this->post(route('genres.store'), ['name' => '  xianxia  '])
        ->assertSessionHasErrors('name');

    $genre = Genre::where('name', 'Xianxia')->firstOrFail();
    $drama = Drama::create(['english_title' => 'Test Drama', 'setting' => 'Historical']);
    $drama->genres()->attach($genre->id);

    // Cannot delete without force when dramas use it
    $this->delete(route('genres.destroy', $genre))
        ->assertSessionHasErrors('genre');
    expect(Genre::find($genre->id))->not->toBeNull();

    // Force delete detaches from dramas and removes genre
    $this->delete(route('genres.destroy', [$genre, 'force' => 1]))
        ->assertRedirect();
    expect(Genre::find($genre->id))->toBeNull();
    expect($drama->fresh()->genres)->toHaveCount(0);
});

test('drama setting CRUD prevents duplicates, syncs renames, and clears on force delete', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $this->post(route('drama-settings.store'), ['name' => 'Kolosal'])->assertRedirect();
    $setting = DramaSetting::where('name', 'Kolosal')->firstOrFail();

    // Duplicate case-insensitive rejected
    $this->post(route('drama-settings.store'), ['name' => '  kolosal  '])
        ->assertSessionHasErrors('name');

    $drama = Drama::create(['english_title' => 'Kolosal Saga', 'setting' => 'Kolosal']);

    // Rename syncs existing dramas
    $this->put(route('drama-settings.update', $setting), ['name' => 'Kolosal Kerajaan'])
        ->assertRedirect();
    expect($drama->fresh()->setting)->toBe('Kolosal Kerajaan');

    // Cannot delete without force when dramas use it
    $this->delete(route('drama-settings.destroy', $setting))
        ->assertSessionHasErrors('setting');
    expect(DramaSetting::find($setting->id))->not->toBeNull();

    // Force delete clears setting on affected dramas
    $this->delete(route('drama-settings.destroy', [$setting, 'force' => 1]))
        ->assertRedirect();
    expect(DramaSetting::find($setting->id))->toBeNull();
    expect($drama->fresh()->setting)->toBeNull();
});

test('platform CRUD prevents duplicates, syncs renames, exposes library props, and clears on force delete', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $this->post(route('platforms.store'), ['name' => 'Bilibili'])->assertRedirect();
    $platform = Platform::where('name', 'Bilibili')->firstOrFail();

    // Duplicate case-insensitive rejected
    $this->post(route('platforms.store'), ['name' => '  bilibili  '])
        ->assertSessionHasErrors('name');

    $drama = Drama::create(['english_title' => 'Heaven Official Blessing', 'platform' => 'Bilibili']);
    LibraryEntry::create(['user_id' => $user->id, 'drama_id' => $drama->id, 'status' => 'watching']);

    // Library exposes managed platforms and includes newly created platform in filter options
    $this->get(route('library.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Library')
            ->has('platforms', 1)
            ->where('platforms.0.name', 'Bilibili')
            ->where('platforms.0.dramasCount', 1)
            ->where('availablePlatforms.0', 'Bilibili')
        );

    // Rename syncs existing dramas
    $this->put(route('platforms.update', $platform), ['name' => 'Bilibili Comics'])
        ->assertRedirect();
    expect($drama->fresh()->platform)->toBe('Bilibili Comics');

    // Cannot delete without force when dramas use it
    $this->delete(route('platforms.destroy', $platform))
        ->assertSessionHasErrors('platform');
    expect(Platform::find($platform->id))->not->toBeNull();

    // Force delete clears platform on affected dramas
    $this->delete(route('platforms.destroy', [$platform, 'force' => 1]))
        ->assertRedirect();
    expect(Platform::find($platform->id))->toBeNull();
    expect($drama->fresh()->platform)->toBeNull();
});

test('actors and reviews CRUD work and isolate per user', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();
    $this->actingAs($user);

    $this->post(route('actors.store'), [
        'name' => 'Bai Lu',
        'chinese_name' => '白鹿',
        'is_favorite' => true,
    ])->assertRedirect();

    $actor = Actor::where('name', 'Bai Lu')->firstOrFail();
    $this->get(route('actors.show', $actor))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('actors/Show'));

    $drama = Drama::create(['english_title' => 'Till the End of the Moon', 'setting' => 'Historical']);
    LibraryEntry::create(['user_id' => $user->id, 'drama_id' => $drama->id, 'status' => 'completed']);

    $this->post(route('reviews.store'), [
        'drama_id' => $drama->id,
        'headline' => 'Crimson eclipse',
        'content' => 'Memorable visual storytelling.',
        'still_urls' => ['https://images.example.com/crimson-eclipse.jpg'],
    ])->assertRedirect();

    $review = Review::firstOrFail();
    expect($review->stills)->toBe(['https://images.example.com/crimson-eclipse.jpg']);

    $this->put(route('reviews.update', $review), [
        'drama_id' => $drama->id,
        'headline' => 'Crimson eclipse',
        'content' => 'Memorable visual storytelling.',
        'keep_stills' => ['https://images.example.com/crimson-eclipse.jpg'],
        'still_urls' => ['https://images.example.com/lantern-scene.jpg'],
    ])->assertSessionHasNoErrors();

    expect($review->fresh()->stills)->toBe([
        'https://images.example.com/crimson-eclipse.jpg',
        'https://images.example.com/lantern-scene.jpg',
    ]);

    $this->put(route('reviews.update', $review), [
        'drama_id' => $drama->id,
        'headline' => 'Crimson eclipse',
        'content' => 'Memorable visual storytelling.',
        'keep_stills' => $review->fresh()->stills,
        'still_urls' => [
            'https://images.example.com/1.jpg',
            'https://images.example.com/2.jpg',
            'https://images.example.com/3.jpg',
            'https://images.example.com/4.jpg',
            'https://images.example.com/5.jpg',
        ],
    ])->assertSessionHasErrors('stills');

    // Owner can view review detail page
    $this->get(route('reviews.show', $review))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('reviews/Show')
            ->where('review.id', $review->id)
            ->where('review.headline', 'Crimson eclipse')
            ->where('review.dramaTitle', 'Till the End of the Moon')
        );

    // Other user cannot view or delete user's review
    $this->actingAs($other);
    $this->get(route('reviews.show', $review))->assertForbidden();
    $this->delete(route('reviews.destroy', $review))->assertForbidden();
});

test('library status filter activates plan_to_watch queue from query string', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $watchingDrama = Drama::create(['english_title' => 'Currently Watching Story']);
    $queuedDrama = Drama::create(['english_title' => 'Queued Story']);

    LibraryEntry::create(['user_id' => $user->id, 'drama_id' => $watchingDrama->id, 'status' => 'watching']);
    LibraryEntry::create(['user_id' => $user->id, 'drama_id' => $queuedDrama->id, 'status' => 'plan_to_watch']);

    $this->get(route('library.index', ['status' => 'plan_to_watch']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Library')
            ->where('filters.status', 'plan_to_watch')
            ->has('dramas', 1)
            ->where('dramas.0.title', 'Queued Story')
        );
});

test('deleted library dramas no longer appear on actor profiles or counts when another user still keeps the drama', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();

    $actor = Actor::create(['name' => 'Xiao Zhan', 'chinese_name' => '肖战']);
    $user->favoriteActors()->attach($actor->id);

    $drama = Drama::create([
        'created_by_user_id' => $user->id,
        'english_title' => 'The Untamed',
        'setting' => 'Historical',
    ]);
    $drama->actors()->attach($actor->id, [
        'character_name' => 'Wei Wuxian',
        'role_type' => 'lead',
    ]);

    LibraryEntry::create([
        'user_id' => $user->id,
        'drama_id' => $drama->id,
        'status' => 'completed',
    ]);
    LibraryEntry::create([
        'user_id' => $otherUser->id,
        'drama_id' => $drama->id,
        'status' => 'watching',
    ]);

    $this->actingAs($user);

    // Before deletion, actor shows 1 drama
    $this->get(route('actors.show', $actor))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('actor.dramas', 1)
            ->where('actor.dramasCount', 1)
        );

    // User deletes the drama from their library (drama row stays because $otherUser still has it)
    $this->delete(route('dramas.destroy', $drama))->assertRedirect(route('library.index'));
    expect(Drama::find($drama->id))->not->toBeNull();

    // User's actor index, actor profile, and dashboard must no longer include the deleted drama
    $this->get(route('actors.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('actors.0.dramasCount', 0)
            ->has('actors.0.dramas', 0)
        );

    $this->get(route('actors.show', $actor))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('actor.dramasCount', 0)
            ->has('actor.dramas', 0)
        );

    $this->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('favoriteActors.0.notableDrama', null)
            ->where('favoriteActors.0.role', null)
        );

    // Other user still sees the drama on the actor profile
    $this->actingAs($otherUser);
    $this->get(route('actors.show', $actor))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('actor.dramasCount', 1)
            ->has('actor.dramas', 1)
        );
});

test('user can set, update, and reset actor avatar framing position', function () {
    Storage::fake('public');

    $user = User::factory()->create();
    $this->actingAs($user);

    $avatar = UploadedFile::fake()->image('zhao-lusi.jpg', 400, 600);

    $this->post(route('actors.store'), [
        'name' => 'Zhao Lusi',
        'chinese_name' => '赵露思',
        'avatar' => $avatar,
        'avatar_position' => ['x' => 42.5, 'y' => 24, 'zoom' => 1.5],
        'is_favorite' => true,
    ])->assertRedirect();

    $actor = Actor::where('name', 'Zhao Lusi')->firstOrFail();
    expect($actor->avatar_path)->not->toBeNull();
    expect($actor->avatarPosition())->toBe([
        'x' => 42.5,
        'y' => 24.0,
        'zoom' => 1.5,
    ]);

    $drama = Drama::create(['english_title' => 'Hidden Love', 'setting' => 'Modern']);
    $drama->actors()->attach($actor->id, ['character_name' => 'Sang Zhi', 'role_type' => 'lead']);
    LibraryEntry::create(['user_id' => $user->id, 'drama_id' => $drama->id, 'status' => 'completed']);

    // Update position without re-uploading avatar
    $this->put(route('actors.update', $actor), [
        'name' => 'Zhao Lusi',
        'chinese_name' => '赵露思',
        'is_favorite' => true,
        'avatar_position' => ['x' => 60, 'y' => 18.25, 'zoom' => 2.1],
    ])->assertRedirect();

    $actor->refresh();
    expect($actor->avatarPosition())->toBe([
        'x' => 60.0,
        'y' => 18.25,
        'zoom' => 2.1,
    ]);

    $this->get(route('actors.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('actors.0.avatarPosition', ['x' => 60, 'y' => 18.25, 'zoom' => 2.1])
        );

    $this->get(route('actors.show', $actor))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('actor.avatarPosition', ['x' => 60, 'y' => 18.25, 'zoom' => 2.1])
        );

    $this->get(route('dramas.show', $drama))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('drama.cast.0.avatarPosition', ['x' => 60, 'y' => 18.25, 'zoom' => 2.1])
        );

    $this->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('favoriteActors.0.avatarPosition', ['x' => 60, 'y' => 18.25, 'zoom' => 2.1])
        );

    // Invalid position bounds fail validation
    $this->put(route('actors.update', $actor), [
        'name' => 'Zhao Lusi',
        'avatar_position' => ['x' => 120, 'y' => -5, 'zoom' => 4],
    ])->assertSessionHasErrors([
        'avatar_position.x',
        'avatar_position.y',
        'avatar_position.zoom',
    ]);

    // Removing avatar resets avatar_position to null (default when presented)
    $this->put(route('actors.update', $actor), [
        'name' => 'Zhao Lusi',
        'remove_avatar' => true,
    ])->assertRedirect();

    $actor->refresh();
    expect($actor->avatar_path)->toBeNull();
    expect($actor->avatar_position)->toBeNull();
    expect($actor->avatarPosition())->toBe(['x' => 50.0, 'y' => 50.0, 'zoom' => 1.0]);
});
