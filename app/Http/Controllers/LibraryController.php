<?php

namespace App\Http\Controllers;

use App\Models\Actor;
use App\Models\Drama;
use App\Models\Genre;
use App\Models\LibraryEntry;
use App\Support\DiaryPresenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class LibraryController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();

        $entries = LibraryEntry::query()
            ->where('user_id', $user->id)
            ->with(['drama.genres', 'drama.actors'])
            ->latest('id')
            ->get();

        $genres = Genre::query()
            ->withCount(['dramas' => function ($query) use ($user): void {
                $query->whereHas('libraryEntries', fn ($q) => $q->where('user_id', $user->id));
            }])
            ->orderBy('name')
            ->get()
            ->map(fn (Genre $genre) => DiaryPresenter::genre($genre))
            ->values();

        $actors = Actor::query()
            ->orderBy('name')
            ->get()
            ->map(fn (Actor $actor) => DiaryPresenter::actor($actor))
            ->values();

        $dramas = $entries
            ->map(fn (LibraryEntry $entry) => DiaryPresenter::dramaFromEntry($entry))
            ->values();

        return Inertia::render('Library', [
            'dramas' => $dramas,
            'genres' => $genres,
            'actors' => $actors,
        ]);
    }

    public function toggleFavorite(Request $request, Drama $drama): RedirectResponse
    {
        $entry = LibraryEntry::query()
            ->where('user_id', $request->user()->id)
            ->where('drama_id', $drama->id)
            ->firstOrFail();

        $entry->update([
            'is_favorite' => ! $entry->is_favorite,
        ]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $entry->is_favorite
                ? "Added \"{$drama->english_title}\" to favorites ♡"
                : "Removed \"{$drama->english_title}\" from favorites.",
        ]);

        return back();
    }

    public function updateStatus(Request $request, Drama $drama): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'string', Rule::in(Drama::STATUSES)],
        ]);

        $entry = LibraryEntry::query()
            ->where('user_id', $request->user()->id)
            ->where('drama_id', $drama->id)
            ->firstOrFail();

        $newStatus = $validated['status'];
        $watchedEpisodes = $entry->watched_episodes;

        if ($newStatus === 'completed' && $drama->total_episodes) {
            $watchedEpisodes = $drama->total_episodes;
        } elseif ($newStatus === 'watching' && $watchedEpisodes === 0) {
            $watchedEpisodes = 1;
        } elseif ($newStatus === 'plan_to_watch') {
            $watchedEpisodes = 0;
        }

        $entry->update([
            'status' => $newStatus,
            'watched_episodes' => $watchedEpisodes,
        ]);

        $statusLabel = match ($newStatus) {
            'watching' => 'Watching',
            'completed' => 'Completed',
            default => 'Plan to Watch',
        };

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "Updated \"{$drama->english_title}\" to {$statusLabel} ♡",
        ]);

        return back();
    }

    public function incrementProgress(Request $request, Drama $drama): RedirectResponse
    {
        $entry = LibraryEntry::query()
            ->where('user_id', $request->user()->id)
            ->where('drama_id', $drama->id)
            ->firstOrFail();

        $nextEpisode = $entry->watched_episodes + 1;
        $total = $drama->total_episodes;

        if ($total && $nextEpisode >= $total) {
            $entry->update([
                'watched_episodes' => $total,
                'status' => 'completed',
            ]);

            Inertia::flash('toast', [
                'type' => 'success',
                'message' => "Completed \"{$drama->english_title}\" ♡",
            ]);

            return back();
        }

        $entry->update([
            'watched_episodes' => $nextEpisode,
            'status' => 'watching',
        ]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "Logged Episode {$nextEpisode} of \"{$drama->english_title}\".",
        ]);

        return back();
    }
}
