<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreOstRequest;
use App\Http\Requests\UpdateOstRequest;
use App\Models\Ost;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

class OstController extends Controller
{
    public function store(StoreOstRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        Ost::create([
            'user_id' => $request->user()->id,
            'drama_id' => $validated['drama_id'] ?? null,
            'entry_type' => $validated['entry_type'] ?? 'track',
            'title' => $validated['title'],
            'chinese_title' => $validated['chinese_title'] ?? null,
            'artist' => $validated['artist'] ?? null,
            'mood' => $validated['mood'] ?? null,
            'lyrics_snippet' => $validated['lyrics_snippet'] ?? null,
            'external_url' => $validated['external_url'] ?? null,
            'is_favorite' => (bool) ($validated['is_favorite'] ?? false),
        ]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => ($validated['entry_type'] ?? 'track') === 'playlist'
                ? 'Added OST playlist to your collection ♡'
                : 'Added OST track to your collection ♡',
        ]);

        return back();
    }

    public function update(UpdateOstRequest $request, Ost $ost): RedirectResponse
    {
        $validated = $request->validated();

        $ost->update([
            'drama_id' => $validated['drama_id'] ?? null,
            'entry_type' => $validated['entry_type'] ?? 'track',
            'title' => $validated['title'],
            'chinese_title' => $validated['chinese_title'] ?? null,
            'artist' => $validated['artist'] ?? null,
            'mood' => $validated['mood'] ?? null,
            'lyrics_snippet' => $validated['lyrics_snippet'] ?? null,
            'external_url' => $validated['external_url'] ?? null,
            'is_favorite' => (bool) ($validated['is_favorite'] ?? false),
        ]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => ($validated['entry_type'] ?? 'track') === 'playlist'
                ? 'Updated OST playlist ♡'
                : 'Updated OST track ♡',
        ]);

        return back();
    }

    public function toggleFavorite(Request $request, Ost $ost): RedirectResponse
    {
        abort_unless($ost->user_id === $request->user()->id, 403);

        $ost->update(['is_favorite' => ! $ost->is_favorite]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $ost->is_favorite ? 'Favorited OST track ♡' : 'Removed OST from favorites.',
        ]);

        return back();
    }

    public function destroy(Request $request, Ost $ost): RedirectResponse
    {
        abort_unless($ost->user_id === $request->user()->id, 403);

        $ost->delete();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Deleted OST track.',
        ]);

        return back();
    }
}
