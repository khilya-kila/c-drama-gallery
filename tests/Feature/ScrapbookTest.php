<?php

use App\Models\Drama;
use App\Models\LibraryEntry;
use App\Models\Review;
use App\Models\ScrapbookBook;
use App\Models\ScrapbookEntry;
use App\Models\ScrapbookPage;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

test('scrapbook page renders user entries and isolates per user', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();

    $drama = Drama::create(['english_title' => 'The Untamed', 'chinese_title' => '陈情令']);
    LibraryEntry::create([
        'user_id' => $user->id,
        'drama_id' => $drama->id,
        'status' => 'completed',
    ]);

    ScrapbookEntry::create([
        'user_id' => $user->id,
        'drama_id' => $drama->id,
        'title' => 'Cloud Recesses First Snow',
        'caption' => 'Lantern light in mountain snow.',
        'image_path' => '/images/stills/gusu-snow.svg',
        'layout_size' => 'wide',
        'mood_tag' => 'Nostalgic',
        'pinned_date' => '2026-11-18',
    ]);

    ScrapbookEntry::create([
        'user_id' => $other->id,
        'title' => 'Other User Secret Board',
    ]);

    $this->actingAs($user);

    $this->get(route('scrapbook.index', ['drama' => $drama->id]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Scrapbook')
            ->where('initialDramaId', (string) $drama->id)
            ->has('entries', 1)
            ->where('entries.0.title', 'Cloud Recesses First Snow')
            ->where('entries.0.layoutSize', 'wide')
            ->where('entries.0.chineseTitle', '陈情令')
            ->has('dramas', 1)
        );
});

test('user can create, update, remove image, and delete scrapbook entries with uploads or urls', function () {
    Storage::fake('public');

    $user = User::factory()->create();
    $other = User::factory()->create();

    $drama = Drama::create(['english_title' => 'Meet Yourself']);
    LibraryEntry::create([
        'user_id' => $user->id,
        'drama_id' => $drama->id,
        'status' => 'completed',
    ]);

    $this->actingAs($user);

    $still = UploadedFile::fake()->image('yunnan.jpg', 800, 600);

    $this->post(route('scrapbook.store'), [
        'drama_id' => $drama->id,
        'title' => 'Morning Tea in Yunnan',
        'caption' => 'Warm sunlight across the courtyard.',
        'mood_tag' => 'Healing',
        'pinned_date' => '2026-11-22',
        'layout_size' => 'tall',
        'image' => $still,
    ])->assertRedirect();

    $entry = ScrapbookEntry::firstOrFail();
    expect($entry->layout_size)->toBe('tall');
    expect($entry->image_path)->not->toBeNull();
    Storage::disk('public')->assertExists($entry->image_path);
    $firstPath = $entry->image_path;

    // Update using an external image URL deletes old uploaded file
    $this->put(route('scrapbook.update', $entry), [
        'drama_id' => '',
        'title' => 'Updated Sunset Still',
        'caption' => 'Switched to external still link.',
        'mood_tag' => 'Dreamy',
        'layout_size' => 'wide',
        'image_url' => 'https://example.com/stills/sunset.jpg',
    ])->assertRedirect();

    $entry->refresh();
    Storage::disk('public')->assertMissing($firstPath);
    expect($entry->drama_id)->toBeNull();
    expect($entry->title)->toBe('Updated Sunset Still');
    expect($entry->layout_size)->toBe('wide');
    expect($entry->image_path)->toBe('https://example.com/stills/sunset.jpg');

    // Remove image clears image_path
    $this->put(route('scrapbook.update', $entry), [
        'title' => 'Text Only Memory',
        'layout_size' => 'square',
        'remove_image' => true,
    ])->assertRedirect();

    $entry->refresh();
    expect($entry->image_path)->toBeNull();
    expect($entry->layout_size)->toBe('square');

    // Invalid image_url or layout_size rejected
    $this->post(route('scrapbook.store'), [
        'title' => 'Invalid Entry',
        'image_url' => 'not-a-url',
        'layout_size' => 'huge',
    ])->assertSessionHasErrors(['image_url', 'layout_size']);

    // Other user cannot update or delete
    $this->actingAs($other);
    $this->put(route('scrapbook.update', $entry), ['title' => 'Hijacked'])->assertForbidden();
    $this->delete(route('scrapbook.destroy', $entry))->assertForbidden();

    // Owner deletes
    $this->actingAs($user);
    $replacement = UploadedFile::fake()->image('final.jpg', 600, 600);
    $this->put(route('scrapbook.update', $entry), [
        'title' => 'Final Still',
        'image' => $replacement,
    ])->assertRedirect();

    $storedPath = $entry->fresh()->image_path;
    Storage::disk('public')->assertExists($storedPath);

    $this->delete(route('scrapbook.destroy', $entry))->assertRedirect();
    expect(ScrapbookEntry::find($entry->id))->toBeNull();
    Storage::disk('public')->assertMissing($storedPath);
});

test('user can create scrapbook books, add and decorate spreads, upload canvas media, and isolate per user', function () {
    Storage::fake('public');

    $user = User::factory()->create();
    $other = User::factory()->create();

    $drama = Drama::create([
        'english_title' => 'The Untamed',
        'chinese_title' => '陈情令',
    ]);
    LibraryEntry::create([
        'user_id' => $user->id,
        'drama_id' => $drama->id,
        'status' => 'completed',
    ]);
    Review::create([
        'user_id' => $user->id,
        'drama_id' => $drama->id,
        'headline' => 'A moonlit farewell',
        'content' => 'A memorable final scene.',
        'entry_date' => '2026-12-17',
        'stills' => [
            'https://images.example.com/review-scene-1.jpg',
            'https://images.example.com/review-scene-2.jpg',
        ],
    ]);
    Review::create([
        'user_id' => $other->id,
        'drama_id' => $drama->id,
        'headline' => 'Private review',
        'content' => 'This still must not appear.',
        'entry_date' => '2026-12-18',
        'stills' => ['https://images.example.com/private-review.jpg'],
    ]);

    $this->actingAs($user);

    // Create a scrapbook book
    $this->post(route('scrapbook.books.store'), [
        'drama_id' => $drama->id,
        'title' => 'The Untamed Journal',
        'subtitle' => 'Cloud Recesses keepsakes',
        'cover_theme' => 'deep-plum',
        'auto_populate' => true,
    ])->assertRedirect();

    $book = ScrapbookBook::firstOrFail();
    expect($book->title)->toBe('The Untamed Journal');
    expect($book->pages)->toHaveCount(1);
    $starterImageUrls = collect($book->pages->first()->items)
        ->where('type', 'photo')
        ->pluck('data.imageUrl');
    expect($starterImageUrls)->toContain(
        'https://images.example.com/review-scene-1.jpg',
        'https://images.example.com/review-scene-2.jpg',
    )->not->toContain('https://images.example.com/private-review.jpg');

    // Upload canvas photo via media endpoint
    $photo = UploadedFile::fake()->image('polaroid.jpg', 600, 600);
    $uploadResponse = $this->postJson(route('scrapbook.media.store'), [
        'image' => $photo,
    ])->assertOk();

    $uploadedPath = $uploadResponse->json('path');
    $uploadedUrl = $uploadResponse->json('url');
    Storage::disk('public')->assertExists($uploadedPath);

    // Add a second spread
    $this->post(route('scrapbook.pages.store', $book), [
        'title' => 'Lotus Pier Memories',
        'paper_theme' => 'dot-grid',
    ])->assertRedirect();

    $book->refresh();
    expect($book->pages)->toHaveCount(2);

    /** @var ScrapbookPage $page2 */
    $page2 = $book->pages->last();
    expect($page2->page_number)->toBe(2);

    // Save canvas items on spread 2
    $this->put(route('scrapbook.pages.update', $page2), [
        'title' => 'Lotus Pier Sunset',
        'paper_theme' => 'blush-petal',
        'items' => [
            [
                'id' => 'item-photo-1',
                'type' => 'photo',
                'x' => 120,
                'y' => 90,
                'width' => 280,
                'height' => 270,
                'rotation' => -3,
                'zIndex' => 2,
                'data' => [
                    'imageUrl' => $uploadedUrl,
                    'caption' => 'Lotus Pier',
                    'frameStyle' => 'polaroid',
                    'tapeStyle' => 'rose',
                ],
            ],
            [
                'id' => 'item-sticker-1',
                'type' => 'sticker',
                'x' => 760,
                'y' => 220,
                'width' => 110,
                'height' => 110,
                'rotation' => 8,
                'zIndex' => 3,
                'data' => ['stickerId' => 'sakura'],
            ],
            [
                'id' => 'item-emoji-1',
                'type' => 'sticker',
                'x' => 320,
                'y' => 280,
                'width' => 96,
                'height' => 96,
                'rotation' => 0,
                'zIndex' => 4,
                'data' => ['stickerId' => 'emoji', 'emoji' => '😊'],
            ],
            [
                'id' => 'item-custom-sticker-1',
                'type' => 'sticker',
                'x' => 900,
                'y' => 300,
                'width' => 110,
                'height' => 110,
                'rotation' => 0,
                'zIndex' => 5,
                'data' => [
                    'stickerId' => 'custom-image',
                    'imageUrl' => 'https://example.com/sticker.png',
                ],
            ],
        ],
    ])->assertRedirect();

    $page2->refresh();
    expect($page2->title)->toBe('Lotus Pier Sunset');
    expect($page2->paper_theme)->toBe('blush-petal');
    expect($page2->items)->toHaveCount(4);
    expect($page2->items[2]['data']['emoji'])->toBe('😊');
    expect($page2->items[3]['data']['imageUrl'])->toBe(
        'https://example.com/sticker.png',
    );

    // Scrapbook index returns books with pages
    $this->get(route('scrapbook.index', ['book' => $book->id]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Scrapbook')
            ->where('initialBookId', $book->id)
            ->has('books', 1)
            ->where('books.0.title', 'The Untamed Journal')
            ->has('books.0.pages', 2)
            ->where('books.0.pages.1.items.0.id', 'item-photo-1')
        );

    // Other user cannot modify or delete user's book or page
    $this->actingAs($other);
    $this->put(route('scrapbook.books.update', $book), [
        'title' => 'Hijacked Book',
        'cover_theme' => 'rose-linen',
    ])->assertForbidden();
    $this->put(route('scrapbook.pages.update', $page2), [
        'paper_theme' => 'cream-paper',
        'items' => [],
    ])->assertForbidden();
    $this->delete(route('scrapbook.pages.destroy', $page2))->assertForbidden();
    $this->delete(route('scrapbook.books.destroy', $book))->assertForbidden();

    // Owner deletes spread 2 and then deletes the book
    $this->actingAs($user);
    $this->delete(route('scrapbook.pages.destroy', $page2))->assertRedirect();
    expect($book->pages()->count())->toBe(1);

    $this->delete(route('scrapbook.books.destroy', $book))->assertRedirect(route('scrapbook.index'));
    expect(ScrapbookBook::find($book->id))->toBeNull();
});

test('auto-populated scrapbook includes all review stills across spreads', function () {
    $user = User::factory()->create();
    $drama = Drama::create(['english_title' => 'The Untamed']);
    $stillGroups = [
        ['https://images.example.com/review-13.jpg', 'https://images.example.com/review-14.jpg'],
        [
            'https://images.example.com/review-7.jpg',
            'https://images.example.com/review-8.jpg',
            'https://images.example.com/review-9.jpg',
            'https://images.example.com/review-10.jpg',
            'https://images.example.com/review-11.jpg',
            'https://images.example.com/review-12.jpg',
        ],
        [
            'https://images.example.com/review-1.jpg',
            'https://images.example.com/review-2.jpg',
            'https://images.example.com/review-3.jpg',
            'https://images.example.com/review-4.jpg',
            'https://images.example.com/review-5.jpg',
            'https://images.example.com/review-6.jpg',
        ],
    ];

    foreach ($stillGroups as $index => $stills) {
        Review::create([
            'user_id' => $user->id,
            'drama_id' => $drama->id,
            'headline' => 'Review '.($index + 1),
            'content' => 'A review with scene stills.',
            'entry_date' => now()->subDays($index)->toDateString(),
            'stills' => $stills,
        ]);
    }

    $this->actingAs($user)
        ->post(route('scrapbook.books.store'), [
            'drama_id' => $drama->id,
            'title' => 'The Untamed Journal',
            'cover_theme' => 'deep-plum',
            'auto_populate' => true,
        ])
        ->assertRedirect();

    $book = ScrapbookBook::firstOrFail();
    expect($book->pages)->toHaveCount(3);

    $generatedImageUrls = $book->pages
        ->flatMap(fn (ScrapbookPage $page) => collect($page->items)
            ->where('type', 'photo')
            ->pluck('data.imageUrl'))
        ->values();

    expect($generatedImageUrls)->toHaveCount(14);
    foreach (array_merge(...$stillGroups) as $stillUrl) {
        expect($generatedImageUrls)->toContain($stillUrl);
    }
});

test('user can move a scrapbook item between spreads without losing unsaved edits', function () {
    $user = User::factory()->create();
    $book = ScrapbookBook::create([
        'user_id' => $user->id,
        'title' => 'The Untamed Journal',
        'cover_theme' => 'deep-plum',
    ]);
    $source = ScrapbookPage::create([
        'scrapbook_book_id' => $book->id,
        'page_number' => 1,
        'title' => 'Opening Spread',
        'paper_theme' => 'cream-paper',
        'items' => [
            [
                'id' => 'moving-note',
                'type' => 'note',
                'x' => 100,
                'y' => 120,
                'width' => 220,
                'height' => 150,
                'rotation' => 0,
                'zIndex' => 2,
                'data' => ['text' => 'Keep this memory'],
            ],
            [
                'id' => 'remaining-note',
                'type' => 'note',
                'x' => 420,
                'y' => 120,
                'width' => 220,
                'height' => 150,
                'rotation' => 0,
                'zIndex' => 3,
                'data' => ['text' => 'Stay on this spread'],
            ],
        ],
    ]);
    $destination = ScrapbookPage::create([
        'scrapbook_book_id' => $book->id,
        'page_number' => 2,
        'title' => 'Favorite Scenes',
        'paper_theme' => 'dot-grid',
        'items' => [
            [
                'id' => 'existing-note',
                'type' => 'note',
                'x' => 100,
                'y' => 120,
                'width' => 220,
                'height' => 150,
                'rotation' => 0,
                'zIndex' => 4,
                'data' => ['text' => 'Already here'],
            ],
        ],
    ]);

    $payload = [
        'title' => 'Edited Opening Spread',
        'paper_theme' => 'blush-petal',
        'items' => $source->items,
        'item_id' => 'moving-note',
        'target_page_id' => $destination->id,
        'target_x' => 490,
        'target_y' => 280,
    ];

    $this->actingAs($user)
        ->put(route('scrapbook.pages.move-item', $source), [
            ...$payload,
            'item_id' => 'missing-item',
        ])
        ->assertSessionHasErrors('item_id');

    expect($source->fresh()->items)->toHaveCount(2);
    expect($destination->fresh()->items)->toHaveCount(1);

    $this->actingAs($user)
        ->put(route('scrapbook.pages.move-item', $source), $payload)
        ->assertSessionHasNoErrors();

    expect($source->fresh()->title)->toBe('Edited Opening Spread');
    expect($source->fresh()->paper_theme)->toBe('blush-petal');
    expect($source->fresh()->items)->toHaveCount(1);
    expect($source->fresh()->items[0]['id'])->toBe('remaining-note');

    $movedItems = $destination->fresh()->items;
    expect($movedItems)->toHaveCount(2);
    expect($movedItems[1]['id'])->toBe('moving-note');
    expect($movedItems[1]['x'])->toBe(490);
    expect($movedItems[1]['y'])->toBe(280);
    expect($movedItems[1]['zIndex'])->toBe(5);

    $otherUser = User::factory()->create();
    $otherBook = ScrapbookBook::create([
        'user_id' => $otherUser->id,
        'title' => 'Another Journal',
        'cover_theme' => 'rose-linen',
    ]);
    $otherPage = ScrapbookPage::create([
        'scrapbook_book_id' => $otherBook->id,
        'page_number' => 1,
        'title' => 'Private Spread',
        'paper_theme' => 'cream-paper',
        'items' => [],
    ]);

    $this->put(route('scrapbook.pages.move-item', $source), [
        'title' => 'Edited Opening Spread',
        'paper_theme' => 'blush-petal',
        'items' => $source->fresh()->items,
        'item_id' => 'remaining-note',
        'target_page_id' => $otherPage->id,
        'target_x' => 490,
        'target_y' => 280,
    ])->assertNotFound();

    expect($source->fresh()->items)->toHaveCount(1);
    expect($otherPage->fresh()->items)->toBe([]);
});
