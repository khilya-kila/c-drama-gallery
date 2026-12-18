<?php

use App\Models\Drama;
use App\Models\LibraryEntry;
use App\Models\Ost;
use App\Models\Quote;
use App\Models\User;
use App\Support\SpotifyUrl;
use Inertia\Testing\AssertableInertia as Assert;

test('quotes and ost page lists user items and isolates per user', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();

    $drama = Drama::create(['english_title' => 'The Untamed', 'chinese_title' => '陈情令']);
    LibraryEntry::create([
        'user_id' => $user->id,
        'drama_id' => $drama->id,
        'status' => 'completed',
    ]);

    Quote::create([
        'user_id' => $user->id,
        'drama_id' => $drama->id,
        'english_line' => 'Right and wrong lie within oneself.',
        'chinese_line' => '是非在己。',
        'speaker' => 'Wei Wuxian',
        'episode_number' => 33,
        'is_favorite' => true,
    ]);

    Ost::create([
        'user_id' => $user->id,
        'drama_id' => $drama->id,
        'title' => 'Wu Ji',
        'chinese_title' => '无羁',
        'artist' => 'Xiao Zhan & Wang Yibo',
        'mood' => 'Bittersweet',
        'external_url' => 'https://open.spotify.com/track/4cOdK2wGLETKBW3PvgPWqT',
        'is_favorite' => true,
    ]);

    Quote::create([
        'user_id' => $other->id,
        'english_line' => 'Private quote from another user.',
    ]);

    Ost::create([
        'user_id' => $other->id,
        'title' => 'Private OST',
        'artist' => 'Other Artist',
    ]);

    $this->actingAs($user);

    $this->get(route('quotes-ost.index', ['tab' => 'ost']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('QuotesOst')
            ->where('initialTab', 'ost')
            ->has('quotes', 1)
            ->where('quotes.0.englishLine', 'Right and wrong lie within oneself.')
            ->where('quotes.0.dramaChineseTitle', '陈情令')
            ->has('osts', 1)
            ->where('osts.0.title', 'Wu Ji')
            ->where('osts.0.spotifyEmbedUrl', 'https://open.spotify.com/embed/track/4cOdK2wGLETKBW3PvgPWqT?utm_source=generator')
            ->where('osts.0.spotifyType', 'track')
            ->has('dramas', 1)
        );
});

test('user can create, update, favorite, and delete quotes with authorization', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();

    $drama = Drama::create(['english_title' => 'Meet Yourself']);
    LibraryEntry::create([
        'user_id' => $user->id,
        'drama_id' => $drama->id,
        'status' => 'completed',
    ]);

    $this->actingAs($user);

    $this->post(route('quotes.store'), [
        'drama_id' => $drama->id,
        'english_line' => 'Only when you slow down can you hear the wind.',
        'chinese_line' => '慢下来，才能听见风的声音。',
        'speaker' => 'Xu Hongdou',
        'episode_number' => 4,
        'is_favorite' => true,
    ])->assertRedirect();

    $quote = Quote::firstOrFail();
    expect($quote->is_favorite)->toBeTrue();
    expect($quote->episode_number)->toBe(4);

    $this->put(route('quotes.update', $quote), [
        'drama_id' => '',
        'english_line' => 'Updated quote line.',
        'speaker' => 'Xu Hongdou',
        'episode_number' => '',
        'is_favorite' => false,
    ])->assertRedirect();

    $quote->refresh();
    expect($quote->drama_id)->toBeNull();
    expect($quote->english_line)->toBe('Updated quote line.');
    expect($quote->episode_number)->toBeNull();
    expect($quote->is_favorite)->toBeFalse();

    $this->patch(route('quotes.favorite', $quote))->assertRedirect();
    expect($quote->fresh()->is_favorite)->toBeTrue();

    // Other user cannot modify or delete
    $this->actingAs($other);
    $this->put(route('quotes.update', $quote), ['english_line' => 'Hacked'])->assertForbidden();
    $this->patch(route('quotes.favorite', $quote))->assertForbidden();
    $this->delete(route('quotes.destroy', $quote))->assertForbidden();

    // Owner deletes
    $this->actingAs($user);
    $this->delete(route('quotes.destroy', $quote))->assertRedirect();
    expect(Quote::find($quote->id))->toBeNull();
});

test('user can create and update osts with spotify link normalization and embed urls', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();

    $drama = Drama::create(['english_title' => 'Till the End of the Moon']);
    LibraryEntry::create([
        'user_id' => $user->id,
        'drama_id' => $drama->id,
        'status' => 'watching',
    ]);

    $this->actingAs($user);

    // Pasting Spotify URI normalizes to HTTPS open.spotify.com URL
    $this->post(route('osts.store'), [
        'drama_id' => $drama->id,
        'title' => 'Black Moonlight',
        'chinese_title' => '黑月光',
        'artist' => 'Zhang Bichen & Mao Buyi',
        'mood' => 'Yearning',
        'lyrics_snippet' => 'Even across lifetimes, the heart remembers.',
        'external_url' => 'spotify:track:1234567890AbCdEfGhIjKl',
        'is_favorite' => true,
    ])->assertRedirect();

    $ost = Ost::firstOrFail();
    expect($ost->external_url)->toBe('https://open.spotify.com/track/1234567890AbCdEfGhIjKl');

    // Pasting Spotify iframe embed code extracts and normalizes URL
    $this->put(route('osts.update', $ost), [
        'drama_id' => $drama->id,
        'title' => 'Black Moonlight',
        'artist' => 'Zhang Bichen & Mao Buyi',
        'external_url' => '<iframe style="border-radius:12px" src="https://open.spotify.com/embed/playlist/37i9dQZF1DXcBWIGoYBM5M?utm_source=generator" width="100%" height="352"></iframe>',
        'is_favorite' => false,
    ])->assertRedirect();

    $ost->refresh();
    expect($ost->external_url)->toBe('https://open.spotify.com/playlist/37i9dQZF1DXcBWIGoYBM5M');
    expect($ost->is_favorite)->toBeFalse();

    // Drama detail page exposes spotifyEmbedUrl on OSTs
    $this->get(route('dramas.show', $drama))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('dramas/Show')
            ->has('osts', 1)
            ->where('osts.0.spotifyEmbedUrl', 'https://open.spotify.com/embed/playlist/37i9dQZF1DXcBWIGoYBM5M?utm_source=generator')
            ->where('osts.0.spotifyType', 'playlist')
        );

    // Non-Spotify external URL stays valid with null spotifyEmbedUrl
    $this->put(route('osts.update', $ost), [
        'drama_id' => $drama->id,
        'title' => 'Black Moonlight',
        'artist' => 'Zhang Bichen & Mao Buyi',
        'external_url' => 'https://music.youtube.com/watch?v=dQw4w9WgXcQ',
    ])->assertRedirect();

    $this->get(route('quotes-ost.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('osts.0.externalUrl', 'https://music.youtube.com/watch?v=dQw4w9WgXcQ')
            ->where('osts.0.spotifyEmbedUrl', null)
        );

    // Invalid URL rejected
    $this->post(route('osts.store'), [
        'title' => 'Bad Link OST',
        'artist' => 'Artist',
        'external_url' => 'not a valid url',
    ])->assertSessionHasErrors('external_url');

    // Toggle favorite
    $this->patch(route('osts.favorite', $ost))->assertRedirect();
    expect($ost->fresh()->is_favorite)->toBeTrue();

    // Other user cannot modify or delete
    $this->actingAs($other);
    $this->put(route('osts.update', $ost), [
        'title' => 'Hacked',
        'artist' => 'Hacker',
    ])->assertForbidden();
    $this->patch(route('osts.favorite', $ost))->assertForbidden();
    $this->delete(route('osts.destroy', $ost))->assertForbidden();

    // Owner deletes
    $this->actingAs($user);
    $this->delete(route('osts.destroy', $ost))->assertRedirect();
    expect(Ost::find($ost->id))->toBeNull();
});

test('user can create an ost playlist without artist and parse playlist context urls', function () {
    $user = User::factory()->create();
    $drama = Drama::create(['english_title' => 'Hidden Love']);
    LibraryEntry::create([
        'user_id' => $user->id,
        'drama_id' => $drama->id,
        'status' => 'completed',
    ]);

    $this->actingAs($user);

    // Spotify playlist URL automatically infers entry_type = playlist and allows null artist
    $this->post(route('osts.store'), [
        'drama_id' => $drama->id,
        'title' => 'Hidden Love Complete OST',
        'external_url' => 'https://open.spotify.com/playlist/37i9dQZF1DXcBWIGoYBM5M?si=abc',
        'is_favorite' => true,
    ])->assertRedirect();

    $playlist = Ost::firstOrFail();
    expect($playlist->entry_type)->toBe('playlist');
    expect($playlist->artist)->toBeNull();

    // Single track without artist still requires artist
    $this->post(route('osts.store'), [
        'entry_type' => 'track',
        'title' => 'Single Track Without Artist',
        'external_url' => 'https://open.spotify.com/track/4cOdK2wGLETKBW3PvgPWqT',
    ])->assertSessionHasErrors('artist');

    $this->get(route('quotes-ost.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('osts.0.entryType', 'playlist')
            ->where('osts.0.spotifyType', 'playlist')
            ->where('osts.0.artist', null)
        );

    // Track URL with playlist context exposes playlistContextUrl
    $parsed = SpotifyUrl::parse('https://open.spotify.com/track/4cOdK2wGLETKBW3PvgPWqT?si=xyz&context=spotify%3Aplaylist%3A37i9dQZF1DXcBWIGoYBM5M');
    expect($parsed)->not->toBeNull();
    expect($parsed['type'])->toBe('track');
    expect($parsed['playlistContextUrl'])->toBe('https://open.spotify.com/playlist/37i9dQZF1DXcBWIGoYBM5M');
});
