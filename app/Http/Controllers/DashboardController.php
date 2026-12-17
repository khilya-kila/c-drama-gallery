<?php

namespace App\Http\Controllers;

use App\Models\Actor;
use App\Models\Genre;
use App\Models\LibraryEntry;
use App\Models\Quote;
use App\Models\Review;
use App\Support\DiaryPresenter;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $user = $request->user();

        $entries = LibraryEntry::query()
            ->where('user_id', $user->id)
            ->with(['drama.genres', 'drama.actors'])
            ->latest('updated_at')
            ->get();

        $dramas = $entries
            ->map(fn (LibraryEntry $entry) => DiaryPresenter::dramaFromEntry($entry))
            ->values();

        $todayKey = now()->toDateString();
        $dramaOfTheDayEntry = $entries
            ->sortBy(fn (LibraryEntry $entry) => hash('sha256', "{$todayKey}:{$user->id}:{$entry->drama_id}"))
            ->first();
        $dramaOfTheDay = $dramaOfTheDayEntry
            ? DiaryPresenter::dramaFromEntry($dramaOfTheDayEntry)
            : null;

        $spotlights = $entries
            ->filter(fn (LibraryEntry $entry) => $entry->drama->banner_path || $entry->drama->poster_path)
            ->sortBy(fn (LibraryEntry $entry) => hash('sha256', "spotlight:{$todayKey}:{$user->id}:{$entry->drama_id}"))
            ->take(3)
            ->map(function (LibraryEntry $entry) {
                $drama = $entry->drama;
                $eyebrow = match ($entry->status) {
                    'watching' => 'Currently Watching Spotlight',
                    'completed' => 'Completed Favorite',
                    default => 'On Your Queue',
                };

                return [
                    'id' => $drama->id,
                    'dramaId' => $drama->id,
                    'eyebrow' => $eyebrow,
                    'title' => $drama->english_title,
                    'chineseTitle' => $drama->chinese_title ?: $drama->original_title,
                    'subtitle' => $drama->synopsis ?: ($entry->personal_notes ?: 'Record, review, and revisit every story in your personal C-Drama gallery.'),
                    'quote' => $entry->personal_notes ? "“{$entry->personal_notes}”" : '“Good dramas, good mood.”',
                    'quoteCaption' => $drama->total_episodes
                        ? ($entry->status === 'watching'
                            ? "Episode {$entry->watched_episodes} of {$drama->total_episodes}"
                            : "{$drama->total_episodes} episodes")
                        : 'Personal C-Drama Gallery',
                    'imageUrl' => $drama->bannerUrl() ?: $drama->posterUrl(),
                    'imageAlt' => "{$drama->english_title} spotlight",
                    'status' => $entry->status,
                    'genres' => $drama->genres->pluck('name')->take(3)->values()->all(),
                ];
            })
            ->values()
            ->all();

        if (count($spotlights) === 0) {
            $spotlights = [[
                'id' => 0,
                'eyebrow' => 'Personal C-Drama Gallery',
                'title' => 'C-Drama Gallery ♡',
                'chineseTitle' => '记录每一部心动的剧',
                'subtitle' => 'Record. Review. Rewatch. Start by adding your first Chinese drama to My Library.',
                'quote' => '“Good dramas, good mood.”',
                'quoteCaption' => 'A quiet corner for stories and late-night episodes.',
                'imageUrl' => '/images/hero/spotlight-untamed.svg',
                'imageAlt' => 'Misty cherry blossom night with glowing red lanterns',
                'status' => 'watching',
                'genres' => ['Romance', 'Historical', 'Fantasy'],
            ]];
        }

        $reviews = Review::query()
            ->where('user_id', $user->id)
            ->with([
                'drama.genres',
                'drama.libraryEntries' => fn ($q) => $q->where('user_id', $user->id),
            ])
            ->latest('entry_date')
            ->latest('id')
            ->take(3)
            ->get()
            ->map(function (Review $review) {
                $formatted = DiaryPresenter::review($review);
                $stills = $formatted['stills'];

                return [
                    ...$formatted,
                    'excerpt' => Str::limit($formatted['content'], 180),
                    'stills' => array_slice($stills, 0, 2),
                    'extraStillCount' => max(0, count($stills) - 2),
                ];
            })
            ->values();

        $favoriteActors = $user->favoriteActors()
            ->with([
                'dramas' => fn ($query) => $query->inUserLibrary($user->id),
            ])
            ->take(6)
            ->get()
            ->map(function (Actor $actor) {
                $parts = preg_split('/\s+/', trim($actor->name)) ?: [$actor->name];
                $initials = collect($parts)
                    ->take(2)
                    ->map(fn (string $part) => Str::upper(Str::substr($part, 0, 1)))
                    ->implode('');

                return [
                    'id' => $actor->id,
                    'name' => $actor->name,
                    'chineseName' => $actor->chinese_name,
                    'initials' => $initials ?: 'AC',
                    'role' => $actor->dramas->first()?->pivot?->character_name,
                    'notableDrama' => $actor->dramas->first()?->english_title,
                    'avatarUrl' => $actor->avatarUrl(),
                    'avatarPosition' => $actor->avatarPosition(),
                ];
            })
            ->values();

        $quotes = Quote::query()
            ->where('user_id', $user->id)
            ->with('drama')
            ->latest('is_favorite')
            ->latest('id')
            ->take(5)
            ->get()
            ->map(fn (Quote $quote) => [
                'id' => $quote->id,
                'chineseLine' => $quote->chinese_line,
                'englishLine' => $quote->english_line,
                'dramaTitle' => $quote->drama->english_title ?? 'Personal Archive',
                'speaker' => $quote->speaker ?? 'Diary Note',
            ])
            ->values()
            ->all();

        if (count($quotes) === 0) {
            $quotes = [[
                'id' => 0,
                'chineseLine' => '慢下来，才能听见风的声音。',
                'englishLine' => 'Save your favorite lines in Quotes & OST to see them appear here.',
                'dramaTitle' => 'C-Drama Gallery',
                'speaker' => 'Welcome Note',
            ]];
        }

        $genreCounts = [];
        foreach ($entries as $entry) {
            foreach ($entry->drama->genres as $genre) {
                $genreCounts[$genre->name] = ($genreCounts[$genre->name] ?? 0) + 1;
            }
        }
        arsort($genreCounts);

        $favoriteGenres = collect($genreCounts)
            ->map(fn (int $count, string $genre) => ['genre' => $genre, 'count' => $count])
            ->values()
            ->take(6);

        $availableGenres = Genre::query()
            ->orderBy('name')
            ->pluck('name')
            ->values();

        return Inertia::render('Dashboard', [
            'spotlights' => $spotlights,
            'dramaOfTheDay' => $dramaOfTheDay,
            'dramas' => $dramas,
            'reviews' => $reviews,
            'favoriteActors' => $favoriteActors,
            'quotes' => $quotes,
            'favoriteGenres' => $favoriteGenres,
            'availableGenres' => $availableGenres,
            'reviewsCount' => Review::query()->where('user_id', $user->id)->count(),
        ]);
    }
}
