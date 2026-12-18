<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreScrapbookBookRequest;
use App\Http\Requests\UpdateScrapbookBookRequest;
use App\Models\Drama;
use App\Models\Ost;
use App\Models\Quote;
use App\Models\ScrapbookBook;
use App\Models\ScrapbookEntry;
use App\Models\ScrapbookPage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;

class ScrapbookBookController extends Controller
{
    public function store(StoreScrapbookBookRequest $request): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validated();

        $book = ScrapbookBook::create([
            'user_id' => $user->id,
            'drama_id' => $validated['drama_id'] ?? null,
            'title' => $validated['title'],
            'subtitle' => $validated['subtitle'] ?? null,
            'cover_theme' => $validated['cover_theme'],
        ]);

        $items = $request->boolean('auto_populate')
            ? $this->buildStarterSpreadItems($user->id, $book->drama_id, $book->title)
            : $this->buildBlankStarterItems($book->title, $book->drama_id);

        ScrapbookPage::create([
            'scrapbook_book_id' => $book->id,
            'page_number' => 1,
            'title' => 'Opening Spread',
            'paper_theme' => 'cream-paper',
            'items' => $items,
        ]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "Created scrapbook “{$book->title}” ♡",
        ]);

        return redirect()->route('scrapbook.index', ['book' => $book->id]);
    }

    public function update(UpdateScrapbookBookRequest $request, ScrapbookBook $book): RedirectResponse
    {
        $validated = $request->validated();

        $book->update([
            'drama_id' => $validated['drama_id'] ?? null,
            'title' => $validated['title'],
            'subtitle' => $validated['subtitle'] ?? null,
            'cover_theme' => $validated['cover_theme'],
        ]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Updated scrapbook cover ♡',
        ]);

        return back();
    }

    public function destroy(Request $request, ScrapbookBook $book): RedirectResponse
    {
        abort_unless($book->user_id === $request->user()->id, 403);

        $book->delete();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Deleted scrapbook.',
        ]);

        return redirect()->route('scrapbook.index');
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function buildBlankStarterItems(string $title, ?int $dramaId): array
    {
        $drama = $dramaId ? Drama::find($dramaId) : null;

        return [
            [
                'id' => 'item-'.Str::lower(Str::random(8)),
                'type' => 'heading',
                'x' => 56,
                'y' => 52,
                'width' => 480,
                'height' => 96,
                'rotation' => -1.5,
                'zIndex' => 2,
                'data' => [
                    'text' => $title,
                    'subtitle' => $drama?->chinese_title ?: ($drama->english_title ?? 'Personal C-Drama Journal'),
                    'style' => 'calligraphy',
                ],
            ],
            [
                'id' => 'item-'.Str::lower(Str::random(8)),
                'type' => 'note',
                'x' => 78,
                'y' => 210,
                'width' => 300,
                'height' => 210,
                'rotation' => -2.5,
                'zIndex' => 3,
                'data' => [
                    'text' => "Drag photos, sticky notes, quotes, OST tickets, and stickers anywhere across these two pages.\n\nDouble-click any card to edit!",
                    'color' => 'blush',
                    'tapeStyle' => 'rose',
                    'fontStyle' => 'handwritten',
                ],
            ],
            [
                'id' => 'item-'.Str::lower(Str::random(8)),
                'type' => 'sticker',
                'x' => 430,
                'y' => 170,
                'width' => 110,
                'height' => 110,
                'rotation' => 10,
                'zIndex' => 4,
                'data' => [
                    'stickerId' => 'sakura',
                ],
            ],
            [
                'id' => 'item-'.Str::lower(Str::random(8)),
                'type' => 'sticker',
                'x' => 980,
                'y' => 520,
                'width' => 120,
                'height' => 120,
                'rotation' => -8,
                'zIndex' => 5,
                'data' => [
                    'stickerId' => 'wax-seal',
                ],
            ],
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function buildStarterSpreadItems(int $userId, ?int $dramaId, string $title): array
    {
        $items = [];
        $z = 1;

        $drama = $dramaId ? Drama::find($dramaId) : null;

        $items[] = [
            'id' => 'item-'.Str::lower(Str::random(8)),
            'type' => 'heading',
            'x' => 48,
            'y' => 44,
            'width' => 490,
            'height' => 92,
            'rotation' => -1,
            'zIndex' => ++$z,
            'data' => [
                'text' => $title,
                'subtitle' => $drama?->chinese_title ?: 'Drama Moments & Keepsakes',
                'style' => 'calligraphy',
            ],
        ];

        $memories = ScrapbookEntry::query()
            ->where('user_id', $userId)
            ->when($dramaId, fn ($q) => $q->where('drama_id', $dramaId))
            ->whereNotNull('image_path')
            ->latest('pinned_date')
            ->take(2)
            ->get();

        $photoCoords = [
            ['x' => 58, 'y' => 165, 'w' => 270, 'h' => 260, 'r' => -3, 'tape' => 'rose'],
            ['x' => 650, 'y' => 70, 'w' => 290, 'h' => 275, 'r' => 2.5, 'tape' => 'cream'],
        ];

        foreach ($memories as $idx => $memory) {
            $pos = $photoCoords[$idx] ?? $photoCoords[0];
            $items[] = [
                'id' => 'item-'.Str::lower(Str::random(8)),
                'type' => 'photo',
                'x' => $pos['x'],
                'y' => $pos['y'],
                'width' => $pos['w'],
                'height' => $pos['h'],
                'rotation' => $pos['r'],
                'zIndex' => ++$z,
                'data' => [
                    'imageUrl' => $memory->imageUrl(),
                    'caption' => $memory->title,
                    'subtitle' => $memory->mood_tag ?: ($memory->pinned_date?->format('d M Y') ?? ''),
                    'frameStyle' => 'polaroid',
                    'tapeStyle' => $pos['tape'],
                ],
            ];
        }

        if ($memories->isEmpty() && $drama?->posterUrl()) {
            $items[] = [
                'id' => 'item-'.Str::lower(Str::random(8)),
                'type' => 'photo',
                'x' => 64,
                'y' => 170,
                'width' => 260,
                'height' => 310,
                'rotation' => -3,
                'zIndex' => ++$z,
                'data' => [
                    'imageUrl' => $drama->posterUrl(),
                    'caption' => $drama->english_title,
                    'subtitle' => $drama->chinese_title ?: '',
                    'frameStyle' => 'polaroid',
                    'tapeStyle' => 'rose',
                ],
            ];
        }

        $quote = Quote::query()
            ->where('user_id', $userId)
            ->when($dramaId, fn ($q) => $q->where('drama_id', $dramaId))
            ->with('drama')
            ->latest('is_favorite')
            ->first();

        if ($quote) {
            $items[] = [
                'id' => 'item-'.Str::lower(Str::random(8)),
                'type' => 'quote',
                'x' => 640,
                'y' => 390,
                'width' => 340,
                'height' => 185,
                'rotation' => -1.5,
                'zIndex' => ++$z,
                'data' => [
                    'englishLine' => $quote->english_line,
                    'chineseLine' => $quote->chinese_line ?? '',
                    'speaker' => $quote->speaker ?? '',
                    'dramaTitle' => $quote->drama->english_title ?? '',
                    'paperStyle' => 'torn',
                ],
            ];
        }

        $ost = Ost::query()
            ->where('user_id', $userId)
            ->when($dramaId, fn ($q) => $q->where('drama_id', $dramaId))
            ->with('drama')
            ->latest('is_favorite')
            ->first();

        if ($ost) {
            $items[] = [
                'id' => 'item-'.Str::lower(Str::random(8)),
                'type' => 'ost',
                'x' => 280,
                'y' => 475,
                'width' => 275,
                'height' => 128,
                'rotation' => 2,
                'zIndex' => ++$z,
                'data' => [
                    'title' => $ost->title,
                    'chineseTitle' => $ost->chinese_title ?? '',
                    'artist' => $ost->artist ?? '',
                    'externalUrl' => $ost->external_url ?? '',
                    'dramaTitle' => $ost->drama->english_title ?? '',
                ],
            ];
        }

        $items[] = [
            'id' => 'item-'.Str::lower(Str::random(8)),
            'type' => 'sticker',
            'x' => 1010,
            'y' => 75,
            'width' => 112,
            'height' => 112,
            'rotation' => 12,
            'zIndex' => ++$z,
            'data' => [
                'stickerId' => 'lantern',
            ],
        ];

        $items[] = [
            'id' => 'item-'.Str::lower(Str::random(8)),
            'type' => 'sticker',
            'x' => 1030,
            'y' => 545,
            'width' => 108,
            'height' => 108,
            'rotation' => -10,
            'zIndex' => ++$z,
            'data' => [
                'stickerId' => 'wax-seal',
            ],
        ];

        return $items;
    }
}
