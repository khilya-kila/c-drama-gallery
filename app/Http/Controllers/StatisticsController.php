<?php

namespace App\Http\Controllers;

use App\Models\LibraryEntry;
use App\Models\Ost;
use App\Models\Quote;
use App\Models\Review;
use App\Models\ScrapbookEntry;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class StatisticsController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $user = $request->user();

        $entries = LibraryEntry::query()
            ->where('user_id', $user->id)
            ->with(['drama.genres', 'drama.actors'])
            ->get();

        $watchingCount = $entries->where('status', 'watching')->count();
        $completedCount = $entries->where('status', 'completed')->count();
        $planToWatchCount = $entries->where('status', 'plan_to_watch')->count();
        $favoritesCount = $entries->where('is_favorite', true)->count();

        $episodesWatched = $entries->sum(function (LibraryEntry $entry): int {
            if ($entry->status === 'completed') {
                return (int) ($entry->drama->total_episodes ?: $entry->watched_episodes);
            }
            if ($entry->status === 'watching') {
                return (int) $entry->watched_episodes;
            }

            return 0;
        });

        $genreMap = [];
        $settingMap = ['Historical' => 0, 'Modern' => 0];
        $platformMap = [];
        $yearMap = [];
        $actorMap = [];

        foreach ($entries as $entry) {
            $drama = $entry->drama;
            $setting = $drama->setting ?: 'Historical';
            $settingMap[$setting] = ($settingMap[$setting] ?? 0) + 1;

            if ($drama->platform) {
                $platformMap[$drama->platform] = ($platformMap[$drama->platform] ?? 0) + 1;
            }

            if ($drama->release_year) {
                $yearKey = (string) $drama->release_year;
                $yearMap[$yearKey] = ($yearMap[$yearKey] ?? 0) + 1;
            }

            foreach ($drama->genres as $genre) {
                $genreMap[$genre->name] = ($genreMap[$genre->name] ?? 0) + 1;
            }

            foreach ($drama->actors as $actor) {
                if (! isset($actorMap[$actor->id])) {
                    $actorMap[$actor->id] = [
                        'id' => $actor->id,
                        'name' => $actor->name,
                        'chineseName' => $actor->chinese_name,
                        'dramaCount' => 0,
                    ];
                }

                $actorMap[$actor->id]['dramaCount']++;
            }
        }

        arsort($genreMap);
        arsort($platformMap);
        krsort($yearMap);
        usort($actorMap, fn (array $a, array $b): int => $b['dramaCount'] <=> $a['dramaCount']
            ?: strcasecmp($a['name'], $b['name']));

        $firstMonth = now()->startOfMonth()->subMonths(5);
        $monthlyActivity = collect(range(0, 5))
            ->map(function (int $offset) use ($entries, $firstMonth): array {
                $month = $firstMonth->copy()->addMonths($offset);
                $nextMonth = $month->copy()->addMonth();

                return [
                    'label' => $month->format('M'),
                    'year' => $month->format('Y'),
                    'count' => $entries->filter(fn (LibraryEntry $entry): bool => $entry->created_at
                        && $entry->created_at->gte($month)
                        && $entry->created_at->lt($nextMonth))->count(),
                ];
            })
            ->values();

        return Inertia::render('Statistics', [
            'summary' => [
                'totalDramas' => $entries->count(),
                'watchingCount' => $watchingCount,
                'completedCount' => $completedCount,
                'planToWatchCount' => $planToWatchCount,
                'favoritesCount' => $favoritesCount,
                'episodesWatched' => $episodesWatched,
                'reviewsCount' => Review::query()->where('user_id', $user->id)->count(),
                'scrapbookCount' => ScrapbookEntry::query()->where('user_id', $user->id)->count(),
                'quotesCount' => Quote::query()->where('user_id', $user->id)->count(),
                'ostsCount' => Ost::query()->where('user_id', $user->id)->count(),
                'favoriteActorsCount' => $user->favoriteActors()->count(),
            ],
            'genreBreakdown' => collect($genreMap)
                ->map(fn (int $count, string $name) => ['name' => $name, 'count' => $count])
                ->values(),
            'settingBreakdown' => collect($settingMap)
                ->map(fn (int $count, string $name) => ['name' => $name, 'count' => $count])
                ->values(),
            'platformBreakdown' => collect($platformMap)
                ->map(fn (int $count, string $name) => ['name' => $name, 'count' => $count])
                ->values(),
            'yearBreakdown' => collect($yearMap)
                ->map(fn (int $count, int|string $year) => ['year' => (string) $year, 'count' => $count])
                ->values(),
            'actorBreakdown' => collect($actorMap)->take(5)->values(),
            'monthlyActivity' => $monthlyActivity,
        ]);
    }
}
