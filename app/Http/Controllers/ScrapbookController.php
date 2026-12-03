<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreScrapbookRequest;
use App\Http\Requests\UpdateScrapbookRequest;
use App\Models\LibraryEntry;
use App\Models\ScrapbookEntry;
use App\Support\DiaryPresenter;
use App\Support\MediaHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ScrapbookController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();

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
            ])
            ->sortBy('title')
            ->values();

        return Inertia::render('Scrapbook', [
            'entries' => $entries,
            'dramas' => $dramas,
        ]);
    }

    public function store(StoreScrapbookRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $imagePath = $request->hasFile('image')
            ? MediaHelper::storeUploaded($request->file('image'), 'scrapbook')
            : null;

        ScrapbookEntry::create([
            'user_id' => $request->user()->id,
            'drama_id' => $validated['drama_id'] ?? null,
            'title' => $validated['title'],
            'caption' => $validated['caption'] ?? null,
            'image_path' => $imagePath,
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
        }

        $scrapbook->update([
            'drama_id' => $validated['drama_id'] ?? null,
            'title' => $validated['title'],
            'caption' => $validated['caption'] ?? null,
            'image_path' => $imagePath,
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
