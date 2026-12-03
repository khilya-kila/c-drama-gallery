<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreQuoteRequest;
use App\Http\Requests\UpdateQuoteRequest;
use App\Models\Quote;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

class QuoteController extends Controller
{
    public function store(StoreQuoteRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        Quote::create([
            'user_id' => $request->user()->id,
            'drama_id' => $validated['drama_id'] ?? null,
            'english_line' => $validated['english_line'],
            'chinese_line' => $validated['chinese_line'] ?? null,
            'speaker' => $validated['speaker'] ?? null,
            'episode_number' => $validated['episode_number'] ?? null,
            'is_favorite' => (bool) ($validated['is_favorite'] ?? false),
        ]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Saved quote to your archive ♡',
        ]);

        return back();
    }

    public function update(UpdateQuoteRequest $request, Quote $quote): RedirectResponse
    {
        $validated = $request->validated();

        $quote->update([
            'drama_id' => $validated['drama_id'] ?? null,
            'english_line' => $validated['english_line'],
            'chinese_line' => $validated['chinese_line'] ?? null,
            'speaker' => $validated['speaker'] ?? null,
            'episode_number' => $validated['episode_number'] ?? null,
            'is_favorite' => (bool) ($validated['is_favorite'] ?? false),
        ]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Updated quote ♡',
        ]);

        return back();
    }

    public function toggleFavorite(Request $request, Quote $quote): RedirectResponse
    {
        abort_unless($quote->user_id === $request->user()->id, 403);

        $quote->update(['is_favorite' => ! $quote->is_favorite]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $quote->is_favorite ? 'Pinned favorite quote ♡' : 'Removed quote from favorites.',
        ]);

        return back();
    }

    public function destroy(Request $request, Quote $quote): RedirectResponse
    {
        abort_unless($quote->user_id === $request->user()->id, 403);

        $quote->delete();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Deleted quote.',
        ]);

        return back();
    }
}
