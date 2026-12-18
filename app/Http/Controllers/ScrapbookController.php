<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreScrapbookRequest;
use App\Http\Requests\UpdateScrapbookRequest;
use App\Models\LibraryEntry;
use App\Models\Ost;
use App\Models\Quote;
use App\Models\ScrapbookBook;
use App\Models\ScrapbookEntry;
use App\Support\DiaryPresenter;
use App\Support\MediaHelper;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ScrapbookController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();

        $books = ScrapbookBook::query()
            ->where('user_id', $user->id)
            ->with(['drama', 'pages'])
            ->latest('updated_at')
            ->latest('id')
            ->get()
            ->map(fn (ScrapbookBook $book) => DiaryPresenter::scrapbookBook($book))
            ->values();

        $entries = ScrapbookEntry::query()
            ->where('user_id', $user->id)
            ->with('drama')
            ->latest('pinned_date')
            ->latest('id')
            ->get()
            ->map(fn (ScrapbookEntry $entry) => DiaryPresenter::scrapbook($entry))
            ->values();

        $dramas = LibraryEntry::query()
            ->where('user_id', $user->id)
            ->with('drama')
            ->get()
            ->map(fn (LibraryEntry $entry) => [
                'id' => $entry->drama->id,
                'title' => $entry->drama->english_title,
                'chineseTitle' => $entry->drama->chinese_title ?: $entry->drama->original_title,
                'posterUrl' => $entry->drama->posterUrl(),
                'bannerUrl' => $entry->drama->bannerUrl(),
            ])
            ->sortBy('title')
            ->values();

        $quotes = Quote::query()
            ->where('user_id', $user->id)
            ->with('drama')
            ->latest('is_favorite')
            ->latest('id')
            ->get()
            ->map(fn (Quote $quote) => DiaryPresenter::quote($quote))
            ->values();

        $osts = Ost::query()
            ->where('user_id', $user->id)
            ->with('drama')
            ->latest('is_favorite')
            ->latest('id')
            ->get()
            ->map(fn (Ost $ost) => DiaryPresenter::ost($ost))
            ->values();

        $dramaQuery = $request->query('drama');
        $initialDramaId = is_numeric($dramaQuery) ? (string) $dramaQuery : 'all';

        $bookQuery = $request->query('book');
        $initialBookId = is_numeric($bookQuery) ? (int) $bookQuery : null;

        return Inertia::render('Scrapbook', [
            'books' => $books,
            'entries' => $entries,
            'dramas' => $dramas,
            'quotes' => $quotes,
            'osts' => $osts,
            'initialDramaId' => $initialDramaId,
            'initialBookId' => $initialBookId,
        ]);
    }

    public function uploadMedia(Request $request): JsonResponse
    {
        $request->validate([
            'image' => ['required', 'image', 'max:4096'],
        ]);

        $path = MediaHelper::storeUploaded($request->file('image'), 'scrapbook/canvas');

        return response()->json([
            'path' => $path,
            'url' => MediaHelper::url($path),
        ]);
    }

    public function store(StoreScrapbookRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $imagePath = null;
        if ($request->hasFile('image')) {
            $imagePath = MediaHelper::storeUploaded($request->file('image'), 'scrapbook');
        } elseif (! empty($validated['image_url'])) {
            $imagePath = $validated['image_url'];
        }

        ScrapbookEntry::create([
            'user_id' => $request->user()->id,
            'drama_id' => $validated['drama_id'] ?? null,
            'title' => $validated['title'],
            'caption' => $validated['caption'] ?? null,
            'image_path' => $imagePath,
            'layout_size' => $validated['layout_size'] ?? 'standard',
            'mood_tag' => $validated['mood_tag'] ?? null,
            'pinned_date' => $validated['pinned_date'] ?? now()->toDateString(),
        ]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Pinned new memory to your Scrapbook ♡',
        ]);

        return back();
    }

    public function update(UpdateScrapbookRequest $request, ScrapbookEntry $scrapbook): RedirectResponse
    {
        $validated = $request->validated();

        $imagePath = $scrapbook->image_path;
        if ($request->boolean('remove_image')) {
            MediaHelper::deleteStored($imagePath);
            $imagePath = null;
        }
        if ($request->hasFile('image')) {
            MediaHelper::deleteStored($imagePath);
            $imagePath = MediaHelper::storeUploaded($request->file('image'), 'scrapbook');
        } elseif (! empty($validated['image_url'])) {
            if ($imagePath !== $validated['image_url']) {
                MediaHelper::deleteStored($imagePath);
                $imagePath = $validated['image_url'];
            }
        }

        $scrapbook->update([
            'drama_id' => $validated['drama_id'] ?? null,
            'title' => $validated['title'],
            'caption' => $validated['caption'] ?? null,
            'image_path' => $imagePath,
            'layout_size' => $validated['layout_size'] ?? $scrapbook->layout_size,
            'mood_tag' => $validated['mood_tag'] ?? null,
            'pinned_date' => $validated['pinned_date'] ?? $scrapbook->pinned_date,
        ]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Updated Scrapbook memory ♡',
        ]);

        return back();
    }

    public function destroy(Request $request, ScrapbookEntry $scrapbook): RedirectResponse
    {
        abort_unless($scrapbook->user_id === $request->user()->id, 403);

        MediaHelper::deleteStored($scrapbook->image_path);
        $scrapbook->delete();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Removed Scrapbook memory.',
        ]);

        return back();
    }
}
