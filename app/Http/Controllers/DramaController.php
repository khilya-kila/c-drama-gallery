<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreDramaRequest;
use App\Http\Requests\UpdateDramaRequest;
use App\Models\Actor;
use App\Models\Drama;
use App\Models\DramaSetting;
use App\Models\Genre;
use App\Models\LibraryEntry;
use App\Models\Ost;
use App\Models\Platform;
use App\Models\Quote;
use App\Models\Review;
use App\Models\ScrapbookEntry;
use App\Support\DiaryPresenter;
use App\Support\MediaHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class DramaController extends Controller
{
    public function show(Request $request, Drama $drama): Response
    {
        $user = $request->user();

        $entry = LibraryEntry::query()
            ->where('user_id', $user->id)
            ->where('drama_id', $drama->id)
            ->with(['drama.genres', 'drama.actors'])
            ->firstOrFail();

        $reviews = Review::query()
            ->where('user_id', $user->id)
            ->where('drama_id', $drama->id)
            ->with(['drama.genres', 'drama.libraryEntries' => fn ($q) => $q->where('user_id', $user->id)])
            ->latest('entry_date')
            ->latest('id')
            ->get()
            ->map(fn (Review $review) => DiaryPresenter::review($review))
            ->values();

        $scrapbookEntries = ScrapbookEntry::query()
            ->where('user_id', $user->id)
            ->where('drama_id', $drama->id)
            ->with('drama')
            ->latest('pinned_date')
            ->latest('id')
            ->get()
            ->map(fn (ScrapbookEntry $scrapbook) => DiaryPresenter::scrapbook($scrapbook))
            ->values();

        $quotes = Quote::query()
            ->where('user_id', $user->id)
            ->where('drama_id', $drama->id)
            ->with('drama')
            ->latest('id')
            ->get()
            ->map(fn (Quote $quote) => DiaryPresenter::quote($quote))
            ->values();

        $osts = Ost::query()
            ->where('user_id', $user->id)
            ->where('drama_id', $drama->id)
            ->with('drama')
            ->latest('id')
            ->get()
            ->map(fn (Ost $ost) => DiaryPresenter::ost($ost))
            ->values();

        $genres = Genre::query()
            ->orderBy('name')
            ->get()
            ->map(fn (Genre $genre) => DiaryPresenter::genre($genre))
            ->values();

        $settings = DramaSetting::query()
            ->orderBy('name')
            ->get()
            ->map(fn (DramaSetting $setting) => DiaryPresenter::dramaSetting($setting))
            ->values();

        $platforms = Platform::query()
            ->orderBy('name')
            ->get()
            ->map(fn (Platform $platform) => DiaryPresenter::platform($platform))
            ->values();

        $actors = Actor::query()
            ->orderBy('name')
            ->get()
            ->map(fn (Actor $actor) => DiaryPresenter::actor($actor))
            ->values();

        return Inertia::render('dramas/Show', [
            'drama' => DiaryPresenter::dramaFromEntry($entry, withDetails: true),
            'reviews' => $reviews,
            'scrapbookEntries' => $scrapbookEntries,
            'quotes' => $quotes,
            'osts' => $osts,
            'genres' => $genres,
            'settings' => $settings,
            'platforms' => $platforms,
            'actors' => $actors,
        ]);
    }

    public function store(StoreDramaRequest $request): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validated();

        $posterPath = $request->hasFile('poster')
            ? MediaHelper::storeUploaded($request->file('poster'), 'posters')
            : ($validated['poster_url'] ?? null);
        $bannerPath = $request->hasFile('banner')
            ? MediaHelper::storeUploaded($request->file('banner'), 'banners')
            : ($validated['banner_url'] ?? null);

        $drama = DB::transaction(function () use ($user, $validated, $posterPath, $bannerPath): Drama {
            $drama = Drama::create([
                'created_by_user_id' => $user->id,
                'english_title' => $validated['english_title'],
                'original_title' => $validated['original_title'] ?? null,
                'chinese_title' => $validated['chinese_title'] ?? null,
                'poster_path' => $posterPath,
                'banner_path' => $bannerPath,
                'synopsis' => $validated['synopsis'] ?? null,
                'release_year' => $validated['release_year'] ?? null,
                'setting' => $validated['setting'] ?? null,
                'director' => $validated['director'] ?? null,
                'platform' => $validated['platform'] ?? null,
                'total_episodes' => $validated['total_episodes'] ?? null,
                'poster_palette' => Drama::DEFAULT_PALETTE,
            ]);

            if (! empty($validated['genre_ids'])) {
                $drama->genres()->sync($validated['genre_ids']);
            }

            if (! empty($validated['cast'])) {
                $drama->actors()->sync($this->formatCastSync($validated['cast']));
            }

            $watchedEpisodes = $this->resolveWatchedEpisodes(
                $validated['status'],
                (int) ($validated['watched_episodes'] ?? 0),
                $validated['total_episodes'] ?? null,
            );

            LibraryEntry::create([
                'user_id' => $user->id,
                'drama_id' => $drama->id,
                'status' => $validated['status'],
                'watched_episodes' => $watchedEpisodes,
                'is_favorite' => (bool) ($validated['is_favorite'] ?? false),
                'personal_notes' => $validated['personal_notes'] ?? null,
            ]);

            return $drama;
        });

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "Added \"{$drama->english_title}\" to your library ♡",
        ]);

        return back();
    }

    public function update(UpdateDramaRequest $request, Drama $drama): RedirectResponse
    {
        $user = $request->user();
        $entry = LibraryEntry::query()
            ->where('user_id', $user->id)
            ->where('drama_id', $drama->id)
            ->firstOrFail();

        $validated = $request->validated();

        $posterPath = $drama->poster_path;
        if ($request->boolean('remove_poster')) {
            MediaHelper::deleteStored($posterPath);
            $posterPath = null;
        }
        if ($request->hasFile('poster')) {
            MediaHelper::deleteStored($posterPath);
            $posterPath = MediaHelper::storeUploaded($request->file('poster'), 'posters');
        } elseif (! empty($validated['poster_url'])) {
            MediaHelper::deleteStored($posterPath);
            $posterPath = $validated['poster_url'];
        }

        $bannerPath = $drama->banner_path;
        if ($request->boolean('remove_banner')) {
            MediaHelper::deleteStored($bannerPath);
            $bannerPath = null;
        }
        if ($request->hasFile('banner')) {
            MediaHelper::deleteStored($bannerPath);
            $bannerPath = MediaHelper::storeUploaded($request->file('banner'), 'banners');
        } elseif (! empty($validated['banner_url'])) {
            MediaHelper::deleteStored($bannerPath);
            $bannerPath = $validated['banner_url'];
        }

        DB::transaction(function () use ($drama, $entry, $validated, $posterPath, $bannerPath): void {
            $drama->update([
                'english_title' => $validated['english_title'],
                'original_title' => $validated['original_title'] ?? null,
                'chinese_title' => $validated['chinese_title'] ?? null,
                'poster_path' => $posterPath,
                'banner_path' => $bannerPath,
                'synopsis' => $validated['synopsis'] ?? null,
                'release_year' => $validated['release_year'] ?? null,
                'setting' => $validated['setting'] ?? null,
                'director' => $validated['director'] ?? null,
                'platform' => $validated['platform'] ?? null,
                'total_episodes' => $validated['total_episodes'] ?? null,
            ]);

            $drama->genres()->sync($validated['genre_ids'] ?? []);
            $drama->actors()->sync($this->formatCastSync($validated['cast'] ?? []));

            $watchedEpisodes = $this->resolveWatchedEpisodes(
                $validated['status'],
                (int) ($validated['watched_episodes'] ?? 0),
                $validated['total_episodes'] ?? null,
            );

            $entry->update([
                'status' => $validated['status'],
                'watched_episodes' => $watchedEpisodes,
                'is_favorite' => (bool) ($validated['is_favorite'] ?? false),
                'personal_notes' => $validated['personal_notes'] ?? null,
            ]);
        });

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "Updated \"{$drama->english_title}\" ♡",
        ]);

        return back();
    }

    public function destroy(Request $request, Drama $drama): RedirectResponse
    {
        $user = $request->user();
        $entry = LibraryEntry::query()
            ->where('user_id', $user->id)
            ->where('drama_id', $drama->id)
            ->firstOrFail();

        $title = $drama->english_title;

        DB::transaction(function () use ($user, $drama, $entry): void {
            $entry->delete();

            Review::query()
                ->where('user_id', $user->id)
                ->where('drama_id', $drama->id)
                ->delete();

            $stillReferenced = LibraryEntry::query()
                ->where('drama_id', $drama->id)
                ->exists();

            if (! $stillReferenced) {
                MediaHelper::deleteStored($drama->poster_path);
                MediaHelper::deleteStored($drama->banner_path);
                $drama->delete();
            }
        });

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "Deleted \"{$title}\" from your library.",
        ]);

        return to_route('library.index');
    }

    /**
     * @param  array<int, array{actor_id: int|string, character_name?: string|null, role_type?: string|null}>  $cast
     * @return array<int, array{character_name: string|null, role_type: string}>
     */
    private function formatCastSync(array $cast): array
    {
        $sync = [];
        foreach ($cast as $member) {
            $actorId = (int) $member['actor_id'];
            $sync[$actorId] = [
                'character_name' => $member['character_name'] ?? null,
                'role_type' => $member['role_type'] ?? 'lead',
            ];
        }

        return $sync;
    }

    private function resolveWatchedEpisodes(string $status, int $watched, ?int $total): int
    {
        if ($status === 'completed' && $total) {
            return $total;
        }

        if ($status === 'plan_to_watch') {
            return 0;
        }

        if ($total) {
            return min(max(0, $watched), $total);
        }

        return max(0, $watched);
    }
}
