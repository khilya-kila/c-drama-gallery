<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreReviewRequest;
use App\Http\Requests\UpdateReviewRequest;
use App\Models\LibraryEntry;
use App\Models\Review;
use App\Support\DiaryPresenter;
use App\Support\MediaHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ReviewController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();

        $reviews = Review::query()
            ->where('user_id', $user->id)
            ->with([
                'drama.genres',
                'drama.libraryEntries' => fn ($q) => $q->where('user_id', $user->id),
            ])
            ->latest('entry_date')
            ->latest('id')
            ->get()
            ->map(fn (Review $review) => DiaryPresenter::review($review))
            ->values();

        $dramas = LibraryEntry::query()
            ->where('user_id', $user->id)
            ->with('drama')
            ->get()
            ->map(fn (LibraryEntry $entry) => [
                'id' => $entry->drama->id,
                'title' => $entry->drama->english_title,
                'chineseTitle' => $entry->drama->chinese_title ?: $entry->drama->original_title,
            ])
            ->sortBy('title')
            ->values();

        return Inertia::render('Reviews', [
            'reviews' => $reviews,
            'dramas' => $dramas,
        ]);
    }

    public function show(Request $request, Review $review): Response
    {
        $user = $request->user();
        abort_unless($review->user_id === $user->id, 403);

        $review->load([
            'drama.genres',
            'drama.libraryEntries' => fn ($q) => $q->where('user_id', $user->id),
        ]);

        $dramas = LibraryEntry::query()
            ->where('user_id', $user->id)
            ->with('drama')
            ->get()
            ->map(fn (LibraryEntry $entry) => [
                'id' => $entry->drama->id,
                'title' => $entry->drama->english_title,
                'chineseTitle' => $entry->drama->chinese_title ?: $entry->drama->original_title,
            ])
            ->sortBy('title')
            ->values();

        return Inertia::render('reviews/Show', [
            'review' => DiaryPresenter::review($review),
            'dramas' => $dramas,
        ]);
    }

    public function store(StoreReviewRequest $request): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validated();

        $stills = [];
        foreach ($request->file('stills', []) as $file) {
            $stills[] = MediaHelper::storeUploaded($file, 'reviews');
        }
        array_push($stills, ...($validated['still_urls'] ?? []));

        Review::create([
            'user_id' => $user->id,
            'drama_id' => $validated['drama_id'],
            'headline' => $validated['headline'],
            'content' => $validated['content'],
            'mood_tag' => $validated['mood_tag'] ?? null,
            'entry_date' => $validated['entry_date'] ?? now()->toDateString(),
            'stills' => $stills,
        ]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Saved your drama reflection ♡',
        ]);

        return back();
    }

    public function update(UpdateReviewRequest $request, Review $review): RedirectResponse
    {
        $validated = $request->validated();

        $existingStills = $review->stills ?? [];
        $keptStills = $validated['keep_stills'] ?? [];
        $finalStills = array_values(array_intersect($existingStills, $keptStills));

        foreach (array_diff($existingStills, $finalStills) as $removedPath) {
            MediaHelper::deleteStored($removedPath);
        }

        foreach ($request->file('stills', []) as $file) {
            $finalStills[] = MediaHelper::storeUploaded($file, 'reviews');
        }
        array_push($finalStills, ...($validated['still_urls'] ?? []));

        $review->update([
            'drama_id' => $validated['drama_id'],
            'headline' => $validated['headline'],
            'content' => $validated['content'],
            'mood_tag' => $validated['mood_tag'] ?? null,
            'entry_date' => $validated['entry_date'] ?? $review->entry_date,
            'stills' => $finalStills,
        ]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Updated review ♡',
        ]);

        return back();
    }

    public function destroy(Request $request, Review $review): RedirectResponse
    {
        abort_unless($review->user_id === $request->user()->id, 403);

        foreach ($review->stills ?? [] as $path) {
            MediaHelper::deleteStored($path);
        }

        $review->delete();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Deleted review.',
        ]);

        return to_route('reviews.index');
    }
}
