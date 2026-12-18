<?php

use App\Models\Actor;
use App\Models\Drama;
use App\Models\Genre;
use App\Models\LibraryEntry;
use App\Models\User;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;

test('statistics show personal library insights', function () {
    Carbon::setTestNow(Carbon::create(2026, 12, 18, 12));

    $user = User::factory()->create();
    $otherUser = User::factory()->create();

    $drama = Drama::create([
        'created_by_user_id' => $user->id,
        'english_title' => 'The Story in My Library',
        'release_year' => 2024,
        'setting' => 'Historical',
        'platform' => 'Stream',
        'total_episodes' => 24,
    ]);
    $genre = Genre::create([
        'name' => 'Romance',
        'slug' => 'romance',
    ]);
    $actor = Actor::create([
        'name' => 'Lin Mei',
        'chinese_name' => '林美',
    ]);
    $drama->genres()->attach($genre);
    $drama->actors()->attach($actor);

    $entry = LibraryEntry::create([
        'user_id' => $user->id,
        'drama_id' => $drama->id,
        'status' => 'completed',
        'watched_episodes' => 22,
        'is_favorite' => true,
    ]);
    $entry->forceFill([
        'created_at' => Carbon::create(2026, 11, 12),
        'updated_at' => Carbon::create(2026, 11, 12),
    ])->save();

    $dramaWithoutSetting = Drama::create([
        'created_by_user_id' => $user->id,
        'english_title' => 'Drama Without a Setting',
        'setting' => null,
    ]);
    LibraryEntry::create([
        'user_id' => $user->id,
        'drama_id' => $dramaWithoutSetting->id,
        'status' => 'plan_to_watch',
    ]);

    $otherDrama = Drama::create([
        'created_by_user_id' => $otherUser->id,
        'english_title' => 'Another User Drama',
        'setting' => 'Modern',
        'platform' => 'Other Platform',
    ]);
    LibraryEntry::create([
        'user_id' => $otherUser->id,
        'drama_id' => $otherDrama->id,
        'status' => 'watching',
    ]);

    $this->actingAs($user)
        ->get(route('statistics.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Statistics')
            ->where('summary.totalDramas', 2)
            ->where('summary.completedCount', 1)
            ->where('summary.watchingCount', 0)
            ->where('summary.planToWatchCount', 1)
            ->where('summary.favoritesCount', 1)
            ->where('summary.episodesWatched', 22)
            ->where('genreBreakdown.0.name', 'Romance')
            ->where('actorBreakdown.0.name', 'Lin Mei')
            ->where('actorBreakdown.0.dramaCount', 1)
            ->has('settingBreakdown', 1)
            ->where('settingBreakdown.0.name', 'Historical')
            ->where('settingBreakdown.0.count', 1)
            ->where('platformBreakdown.0.name', 'Stream')
            ->where('platformBreakdown.0.count', 1)
            ->where('platformBreakdown.1.name', 'Not recorded')
            ->where('platformBreakdown.1.count', 1)
            ->where('yearBreakdown.0.year', '2024')
            ->where('yearBreakdown.0.count', 1)
            ->where('yearBreakdown.1.year', 'Not recorded')
            ->where('yearBreakdown.1.count', 1)
            ->has('monthlyActivity', 6)
            ->where('monthlyActivity.4.count', 1)
        );

    $entry->update(['watched_episodes' => 21]);

    $this->get(route('statistics.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('summary.episodesWatched', 21)
        );

    Carbon::setTestNow();
});
