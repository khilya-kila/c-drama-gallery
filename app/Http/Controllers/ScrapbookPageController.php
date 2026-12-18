<?php

namespace App\Http\Controllers;

use App\Http\Requests\MoveScrapbookItemRequest;
use App\Http\Requests\StoreScrapbookPageRequest;
use App\Http\Requests\UpdateScrapbookPageRequest;
use App\Models\ScrapbookBook;
use App\Models\ScrapbookPage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class ScrapbookPageController extends Controller
{
    public function store(StoreScrapbookPageRequest $request, ScrapbookBook $book): RedirectResponse
    {
        $validated = $request->validated();
        $nextPageNumber = ((int) $book->pages()->max('page_number')) + 1;

        $page = ScrapbookPage::create([
            'scrapbook_book_id' => $book->id,
            'page_number' => $nextPageNumber,
            'title' => $validated['title'] ?? "Spread {$nextPageNumber}",
            'paper_theme' => $validated['paper_theme'],
            'items' => $validated['items'] ?? [],
        ]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "Added Spread {$page->page_number} ♡",
        ]);

        return back();
    }

    public function update(UpdateScrapbookPageRequest $request, ScrapbookPage $page): RedirectResponse
    {
        $validated = $request->validated();

        $page->update([
            'title' => $validated['title'] ?? $page->title,
            'paper_theme' => $validated['paper_theme'],
            'items' => $validated['items'],
        ]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Saved scrapbook spread ♡',
        ]);

        return back();
    }

    public function moveItem(MoveScrapbookItemRequest $request, ScrapbookPage $page): RedirectResponse
    {
        $validated = $request->validated();
        $targetPage = ScrapbookPage::query()
            ->where('scrapbook_book_id', $page->scrapbook_book_id)
            ->whereKey($validated['target_page_id'])
            ->firstOrFail();

        if ($targetPage->is($page)) {
            throw ValidationException::withMessages([
                'target_page_id' => 'Choose a different spread for this item.',
            ]);
        }

        DB::transaction(function () use ($page, $targetPage, $validated): void {
            $lockedPages = ScrapbookPage::query()
                ->whereIn('id', [$page->id, $targetPage->id])
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');
            $source = $lockedPages->get($page->id);
            $target = $lockedPages->get($targetPage->id);

            if (! $source instanceof ScrapbookPage || ! $target instanceof ScrapbookPage) {
                abort(404);
            }

            $sourceItems = array_values($validated['items']);
            $selectedItems = array_values(array_filter(
                $sourceItems,
                fn (array $item): bool => $item['id'] === $validated['item_id'],
            ));

            if (count($selectedItems) !== 1) {
                throw ValidationException::withMessages([
                    'item_id' => 'The selected item is no longer on this spread.',
                ]);
            }

            $movingItem = $selectedItems[0];
            $sourceItems = array_values(array_filter(
                $sourceItems,
                fn (array $item): bool => $item['id'] !== $validated['item_id'],
            ));
            $targetItems = $target->items ?? [];

            if (count($targetItems) >= 80) {
                throw ValidationException::withMessages([
                    'target_page_id' => 'The destination spread is full. Remove an item before moving content to it.',
                ]);
            }

            $movingItem['x'] = (float) $validated['target_x'];
            $movingItem['y'] = (float) $validated['target_y'];
            $movingItem['zIndex'] = min(
                1000,
                ($targetItems === [] ? 0 : max(array_map(
                    static fn (array $item): int => (int) ($item['zIndex'] ?? 0),
                    $targetItems,
                ))) + 1,
            );
            $targetItems[] = $movingItem;

            $source->update([
                'title' => $validated['title'] ?? $source->title,
                'paper_theme' => $validated['paper_theme'],
                'items' => $sourceItems,
            ]);
            $target->update(['items' => $targetItems]);
        });

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "Moved item to spread {$targetPage->page_number} ♡",
        ]);

        return back();
    }

    public function destroy(Request $request, ScrapbookPage $page): RedirectResponse
    {
        $book = $page->book;
        abort_unless($book !== null && $book->user_id === $request->user()->id, 403);

        if ($book->pages()->count() <= 1) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => 'A scrapbook needs at least one spread.',
            ]);

            return back();
        }

        $page->delete();

        $book->pages()->get()->values()->each(function (ScrapbookPage $remaining, int $index): void {
            $targetNumber = $index + 1;
            if ($remaining->page_number !== $targetNumber) {
                $remaining->update(['page_number' => $targetNumber]);
            }
        });

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Removed spread.',
        ]);

        return back();
    }
}
