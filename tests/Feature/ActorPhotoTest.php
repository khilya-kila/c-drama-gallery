<?php

use App\Models\Actor;
use App\Models\ActorPhoto;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

test('actor supports a main profile photo alongside multiple gallery photos on detail page', function () {
    Storage::fake('public');

    $user = User::factory()->create();
    $this->actingAs($user);

    $avatar = UploadedFile::fake()->image('main-profile.jpg', 400, 500);
    $photoOne = UploadedFile::fake()->image('gallery-1.jpg', 600, 800);
    $photoTwo = UploadedFile::fake()->image('gallery-2.jpg', 600, 800);

    $this->post(route('actors.store'), [
        'name' => 'Zhou Yiran',
        'chinese_name' => '周翊然',
        'avatar' => $avatar,
        'gallery_photos' => [$photoOne, $photoTwo],
    ])->assertRedirect();

    $actor = Actor::where('name', 'Zhou Yiran')->firstOrFail();
    expect($actor->avatar_path)->not->toBeNull();
    expect($actor->photos)->toHaveCount(2);

    Storage::disk('public')->assertExists($actor->avatar_path);
    foreach ($actor->photos as $photo) {
        Storage::disk('public')->assertExists($photo->path);
    }

    $this->get(route('actors.show', $actor))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('actors/Show')
            ->where('actor.avatarUrl', $actor->avatarUrl())
            ->where('actor.photosCount', 2)
            ->has('actor.photos', 2)
        );
});

test('actor profile avatar accepts and updates to an http image url', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $this->post(route('actors.store'), [
        'name' => 'Zhao Jinmai',
        'avatar_url' => ' https://images.example.com/zhao-jinmai.jpg ',
    ])->assertSessionHasNoErrors();

    $actor = Actor::where('name', 'Zhao Jinmai')->firstOrFail();
    expect($actor->avatar_path)->toBe('https://images.example.com/zhao-jinmai.jpg');

    $this->put(route('actors.update', $actor), [
        'name' => 'Zhao Jinmai',
        'avatar_url' => 'https://images.example.com/zhao-jinmai-new.jpg',
    ])->assertSessionHasNoErrors();

    expect($actor->fresh()->avatar_path)->toBe('https://images.example.com/zhao-jinmai-new.jpg');
});

test('user can add, update, promote to profile, and delete actor gallery photos', function () {
    Storage::fake('public');

    $user = User::factory()->create();
    $this->actingAs($user);

    $actor = Actor::create([
        'created_by_user_id' => $user->id,
        'name' => 'Lu Yuxiao',
        'chinese_name' => '卢昱晓',
        'avatar_path' => UploadedFile::fake()->image('avatar.jpg', 300, 300)->store('actors', 'public'),
    ]);

    // Add multiple photos with captions
    $this->post(route('actors.photos.store', $actor), [
        'photos' => [
            UploadedFile::fake()->image('look-1.jpg', 500, 700),
            UploadedFile::fake()->image('look-2.jpg', 500, 700),
        ],
        'captions' => ['My Journey to You', 'Blossoms in Adversity'],
    ])->assertRedirect();

    $actor->refresh();
    expect($actor->photos)->toHaveCount(2);
    expect($actor->photos[0]->caption)->toBe('My Journey to You');
    expect($actor->photos[1]->caption)->toBe('Blossoms in Adversity');

    $firstPhoto = $actor->photos[0];
    $oldFirstPath = $firstPhoto->path;

    // Update (replace image & edit caption)
    $this->put(route('actors.photos.update', [$actor, $firstPhoto]), [
        'photo' => UploadedFile::fake()->image('look-1-updated.jpg', 500, 700),
        'caption' => 'Updated still caption',
    ])->assertRedirect();

    $firstPhoto->refresh();
    expect($firstPhoto->path)->not->toBe($oldFirstPath);
    expect($firstPhoto->caption)->toBe('Updated still caption');
    Storage::disk('public')->assertMissing($oldFirstPath);
    Storage::disk('public')->assertExists($firstPhoto->path);

    // Promote second photo as main profile photo without removing it from gallery
    $secondPhoto = $actor->photos[1];
    $previousAvatarPath = $actor->avatar_path;

    $this->patch(route('actors.photos.set-profile', [$actor, $secondPhoto]))
        ->assertRedirect();

    $actor->refresh();
    expect($actor->avatar_path)->not->toBe($previousAvatarPath);
    expect($actor->avatar_path)->not->toBe($secondPhoto->path);
    Storage::disk('public')->assertMissing($previousAvatarPath);
    Storage::disk('public')->assertExists($actor->avatar_path);
    Storage::disk('public')->assertExists($secondPhoto->path);

    // Delete first gallery photo
    $deletedPath = $firstPhoto->path;
    $this->delete(route('actors.photos.destroy', [$actor, $firstPhoto]))
        ->assertRedirect();

    expect(ActorPhoto::find($firstPhoto->id))->toBeNull();
    Storage::disk('public')->assertMissing($deletedPath);
    expect($actor->photos()->count())->toBe(1);
});

test('user can remove and add gallery photos via actor update and actor delete cleans up all files', function () {
    Storage::fake('public');

    $user = User::factory()->create();
    $this->actingAs($user);

    $avatar = UploadedFile::fake()->image('main.jpg', 300, 400);
    $galleryA = UploadedFile::fake()->image('a.jpg', 400, 500);
    $galleryB = UploadedFile::fake()->image('b.jpg', 400, 500);

    $this->post(route('actors.store'), [
        'name' => 'Cheng Lei',
        'avatar' => $avatar,
        'gallery_photos' => [$galleryA, $galleryB],
    ])->assertRedirect();

    $actor = Actor::where('name', 'Cheng Lei')->firstOrFail();
    $photoToRemove = $actor->photos[0];
    $keptPhoto = $actor->photos[1];
    $galleryC = UploadedFile::fake()->image('c.jpg', 400, 500);

    $this->put(route('actors.update', $actor), [
        'name' => 'Cheng Lei',
        'remove_photo_ids' => [$photoToRemove->id],
        'gallery_photos' => [$galleryC],
    ])->assertRedirect();

    $actor->refresh();
    expect($actor->photos)->toHaveCount(2);
    Storage::disk('public')->assertMissing($photoToRemove->path);
    Storage::disk('public')->assertExists($keptPhoto->path);

    $allPaths = [
        $actor->avatar_path,
        ...$actor->photos->pluck('path')->all(),
    ];

    $this->delete(route('actors.destroy', $actor))
        ->assertRedirect(route('actors.index'));

    foreach ($allPaths as $path) {
        Storage::disk('public')->assertMissing($path);
    }
});

test('updating or deleting a photo belonging to a different actor returns 404', function () {
    Storage::fake('public');

    $user = User::factory()->create();
    $this->actingAs($user);

    $actorA = Actor::create(['created_by_user_id' => $user->id, 'name' => 'Actor A']);
    $actorB = Actor::create(['created_by_user_id' => $user->id, 'name' => 'Actor B']);

    $photoA = $actorA->photos()->create([
        'path' => UploadedFile::fake()->image('a.jpg')->store('actors/gallery', 'public'),
    ]);

    $this->put(route('actors.photos.update', [$actorB, $photoA]), [
        'caption' => 'Should fail',
    ])->assertNotFound();

    $this->delete(route('actors.photos.destroy', [$actorB, $photoA]))
        ->assertNotFound();

    expect(ActorPhoto::find($photoA->id))->not->toBeNull();
});

test('actor media album supports gif and video uploads, custom landscape/featured frames, and custom user layout ordering', function () {
    Storage::fake('public');

    $user = User::factory()->create();
    $this->actingAs($user);

    $avatar = UploadedFile::fake()->image('profile.jpg', 400, 400)->store('actors', 'public');
    $actor = Actor::create([
        'created_by_user_id' => $user->id,
        'name' => 'Zhang Linghe',
        'chinese_name' => '张凌赫',
        'avatar_path' => $avatar,
    ]);

    $gif = UploadedFile::fake()->create('smile.gif', 250, 'image/gif');
    $video = UploadedFile::fake()->create('edit-clip.mp4', 1200, 'video/mp4');
    $landscapePhoto = UploadedFile::fake()->image('wide-scene.jpg', 1280, 720);

    $this->post(route('actors.photos.store', $actor), [
        'photos' => [$gif, $video, $landscapePhoto],
        'captions' => ['Sunny smile GIF', 'Fancam clip', 'Wide still'],
        'layout_sizes' => ['square', 'featured', 'landscape'],
    ])->assertRedirect();

    $actor->load('photos');
    expect($actor->photos)->toHaveCount(3);
    expect($actor->photos[0]->media_type)->toBe('image');
    expect($actor->photos[0]->layout_size)->toBe('square');
    expect($actor->photos[1]->media_type)->toBe('video');
    expect($actor->photos[1]->layout_size)->toBe('featured');
    expect($actor->photos[2]->media_type)->toBe('image');
    expect($actor->photos[2]->layout_size)->toBe('landscape');

    // Videos cannot be promoted to main profile photo
    $videoPhoto = $actor->photos[1];
    $this->patch(route('actors.photos.set-profile', [$actor, $videoPhoto]))
        ->assertSessionHasErrors('photo');
    expect($actor->fresh()->avatar_path)->toBe($avatar);

    // User arranges custom order and frame sizes (like Mobile Legends skin album)
    $this->patch(route('actors.photos.layout', $actor), [
        'items' => [
            ['id' => $actor->photos[2]->id, 'layout_size' => 'banner'],
            ['id' => $actor->photos[0]->id, 'layout_size' => 'portrait'],
            ['id' => $actor->photos[1]->id, 'layout_size' => 'featured'],
        ],
    ])->assertRedirect();

    $this->get(route('actors.show', $actor))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('actors/Show')
            ->where('actor.photos.0.id', $actor->photos[2]->id)
            ->where('actor.photos.0.layoutSize', 'banner')
            ->where('actor.photos.1.id', $actor->photos[0]->id)
            ->where('actor.photos.1.layoutSize', 'portrait')
            ->where('actor.photos.2.id', $actor->photos[1]->id)
            ->where('actor.photos.2.mediaType', 'video')
            ->where('actor.photos.2.layoutSize', 'featured')
        );

    // Update layout_size on single item edit
    $this->put(route('actors.photos.update', [$actor, $actor->photos[0]]), [
        'caption' => 'Renamed GIF',
        'layout_size' => 'landscape',
    ])->assertRedirect();

    expect($actor->photos[0]->fresh()->layout_size)->toBe('landscape');
    expect($actor->photos[0]->fresh()->caption)->toBe('Renamed GIF');
});

test('user can add, update, promote to profile, and delete actor media using external URLs', function () {
    Storage::fake('public');

    $user = User::factory()->create();
    $this->actingAs($user);

    $actor = Actor::create([
        'created_by_user_id' => $user->id,
        'name' => 'Tan Jianci',
        'chinese_name' => '檀健次',
    ]);

    // Add via actor.photos.store with links (image, GIF, and video)
    $this->post(route('actors.photos.store', $actor), [
        'links' => [
            [
                'url' => 'https://cdn.example.com/photos/xiangliu.jpg',
                'caption' => 'Xiang Liu portrait',
                'layout_size' => 'portrait',
            ],
            [
                'url' => 'https://cdn.example.com/clips/stage-cut.mp4',
                'caption' => 'Stage clip',
                'layout_size' => 'banner',
            ],
            [
                'url' => 'https://cdn.example.com/media/123456',
                'media_type' => 'video',
                'caption' => 'CDN video without extension',
                'layout_size' => 'landscape',
            ],
        ],
    ])->assertRedirect();

    $actor->load('photos');
    expect($actor->photos)->toHaveCount(3);
    expect($actor->photos[0]->url())->toBe('https://cdn.example.com/photos/xiangliu.jpg');
    expect($actor->photos[0]->media_type)->toBe('image');
    expect($actor->photos[1]->media_type)->toBe('video');
    expect($actor->photos[1]->layout_size)->toBe('banner');
    expect($actor->photos[2]->media_type)->toBe('video');
    expect($actor->photos[2]->layout_size)->toBe('landscape');

    // Update link URL & media type
    $this->put(route('actors.photos.update', [$actor, $actor->photos[0]]), [
        'photo_url' => 'https://cdn.example.com/photos/shenyi.gif',
        'caption' => 'Shen Yi GIF',
        'layout_size' => 'square',
    ])->assertRedirect();

    $updated = $actor->photos[0]->fresh();
    expect($updated->path)->toBe('https://cdn.example.com/photos/shenyi.gif');
    expect($updated->media_type)->toBe('image');
    expect($updated->layout_size)->toBe('square');

    // Promote external URL photo as main profile photo
    $this->patch(route('actors.photos.set-profile', [$actor, $updated]))
        ->assertRedirect();

    expect($actor->fresh()->avatarUrl())->toBe('https://cdn.example.com/photos/shenyi.gif');

    // Adding via gallery_links on actor update also works
    $this->put(route('actors.update', $actor), [
        'name' => 'Tan Jianci',
        'gallery_links' => ['https://cdn.example.com/photos/extra.webp'],
    ])->assertRedirect();

    expect($actor->photos()->count())->toBe(4);
    expect($actor->photos()->reorder('id', 'desc')->first()->path)->toBe('https://cdn.example.com/photos/extra.webp');

    // Deleting an external-URL item deletes the DB record without touching Storage
    $this->delete(route('actors.photos.destroy', [$actor, $updated]))
        ->assertRedirect();

    expect(ActorPhoto::find($updated->id))->toBeNull();
});
