<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreScrapbookPageRequest;
use App\Http\Requests\UpdateScrapbookPageRequest;
use App\Models\ScrapbookBook;
use App\Models\ScrapbookPage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
