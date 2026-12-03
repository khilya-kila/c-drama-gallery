<?php

namespace App\Http\Controllers;

use App\Http\Requests\LibraryFilterRequest;
use App\Models\Actor;
use App\Models\Drama;
use App\Models\DramaSetting;
use App\Models\Genre;
use App\Models\LibraryEntry;
use App\Models\Platform;
use App\Support\DiaryPresenter;
use App\Support\DramaLibraryQuery;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class LibraryController extends Controller
{
    public function index(LibraryFilterRequest $request): Response
    {
        $user = $request->user();
        $filters = $request->normalizedFilters();

        $filteredEntries = DramaLibraryQuery::build($user, $filters)->get();

        $allUserEntries = LibraryEntry::query()
            ->where('user_id', $user->id)
            ->with('drama')
            ->get();

        $statusCounts = [
            'all' => $allUserEntries->count(),
            'watching' => $allUserEntries->where('status', 'watching')->count(),
            'completed' => $allUserEntries->where('status', 'completed')->count(),
            'plan_to_watch' => $allUserEntries->where('status', 'plan_to_watch')->count(),
        ];

        $platformCounts = $allUserEntries
            ->pluck('drama.platform')
            ->filter(fn (?string $platform) => $platform !== null && trim($platform) !== '')
            ->countBy(fn (string $name) => mb_strtolower($name));

        $platforms = Platform::query()
            ->orderBy('name')
            ->get()
            ->map(fn (Platform $platform) => DiaryPresenter::platform(
                $platform,
                (int) ($platformCounts[mb_strtolower($platform->name)] ?? 0),
            ))
            ->values();

        $availablePlatforms = $platforms
            ->pluck('name')
            ->merge(
                $allUserEntries
                    ->pluck('drama.platform')
                    ->filter(fn (?string $platform) => $platform !== null && trim($platform) !== ''),
            )
            ->unique(fn (string $platform) => mb_strtolower($platform))
            ->sort()
            ->values();

        $availableYears = $allUserEntries
            ->pluck('drama.release_year')
            ->filter()
            ->unique()
            ->sortDesc()
            ->values();

        $genres = Genre::query()
            ->withCount(['dramas' => function ($query) use ($user): void {
                $query->whereHas('libraryEntries', fn ($q) => $q->where('user_id', $user->id));
            }])
            ->orderBy('name')
            ->get()
            ->map(fn (Genre $genre) => DiaryPresenter::genre($genre))
            ->values();

        $settingCounts = $allUserEntries
            ->pluck('drama.setting')
            ->filter()
            ->countBy(fn (string $name) => mb_strtolower($name));

        $settings = DramaSetting::query()
            ->orderBy('name')
            ->get()
            ->map(fn (DramaSetting $setting) => DiaryPresenter::dramaSetting(
                $setting,
                (int) ($settingCounts[mb_strtolower($setting->name)] ?? 0),
            ))
            ->values();

        $actors = Actor::query()
            ->orderBy('name')
            ->get()
            ->map(fn (Actor $actor) => DiaryPresenter::actor($actor))
            ->values();

        $dramas = $filteredEntries
            ->map(fn (LibraryEntry $entry) => DiaryPresenter::dramaFromEntry($entry))
            ->values();

        return Inertia::render('Library', [
            'dramas' => $dramas,
            'genres' => $genres,
            'settings' => $settings,
            'platforms' => $platforms,
            'actors' => $actors,
            'filters' => $filters,
            'totalLibraryCount' => $allUserEntries->count(),
            'statusCounts' => $statusCounts,
            'availablePlatforms' => $availablePlatforms,
            'availableYears' => $availableYears,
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
