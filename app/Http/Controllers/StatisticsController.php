<?php

namespace App\Http\Controllers;

use App\Models\LibraryEntry;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class StatisticsController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $user = $request->user();

        $entries = $user->libraryEntries()
            ->with(['drama.genres', 'drama.actors'])
            ->get();

        $watchingCount = $entries->where('status', 'watching')->count();
        $completedCount = $entries->where('status', 'completed')->count();
        $planToWatchCount = $entries->where('status', 'plan_to_watch')->count();
        $favoritesCount = $entries->where('is_favorite', true)->count();

        $episodesWatched = $entries
            ->whereIn('status', ['watching', 'completed'])
            ->sum('watched_episodes');

        $genreMap = [];
        $settingMap = [];
        $platformMap = [];
        $yearMap = [];
        $actorMap = [];
        $missingPlatformCount = 0;
        $missingYearCount = 0;

        foreach ($entries as $entry) {
            $drama = $entry->drama;
            if ($drama->setting !== null && $drama->setting !== '') {
                $settingMap[$drama->setting] = ($settingMap[$drama->setting] ?? 0) + 1;
            }

            $platform = trim((string) $drama->platform);
            if ($platform !== '') {
                $platformMap[$platform] = ($platformMap[$platform] ?? 0) + 1;
            } else {
                $missingPlatformCount++;
            }

            if ($drama->release_year !== null) {
                $yearKey = (string) $drama->release_year;
                $yearMap[$yearKey] = ($yearMap[$yearKey] ?? 0) + 1;
            } else {
                $missingYearCount++;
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
        arsort($settingMap);
        arsort($platformMap);
        krsort($yearMap);
        usort($actorMap, fn (array $a, array $b): int => $b['dramaCount'] <=> $a['dramaCount']
            ?: strcasecmp($a['name'], $b['name']));

        $platformBreakdown = collect($platformMap)
            ->map(fn (int $count, string $name) => ['name' => $name, 'count' => $count])
            ->values();
        if ($missingPlatformCount > 0) {
            $platformBreakdown->push(['name' => 'Not recorded', 'count' => $missingPlatformCount]);
        }

        $yearBreakdown = collect($yearMap)
            ->map(fn (int $count, int|string $year) => ['year' => (string) $year, 'count' => $count])
            ->values();
        if ($missingYearCount > 0) {
            $yearBreakdown->push(['year' => 'Not recorded', 'count' => $missingYearCount]);
        }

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
                'reviewsCount' => $user->reviews()->count(),
                'scrapbookCount' => $user->scrapbookEntries()->count(),
                'quotesCount' => $user->quotes()->count(),
                'ostsCount' => $user->osts()->count(),
                'favoriteActorsCount' => $user->favoriteActors()->count(),
            ],
            'genreBreakdown' => collect($genreMap)
                ->map(fn (int $count, string $name) => ['name' => $name, 'count' => $count])
                ->values(),
            'settingBreakdown' => collect($settingMap)
                ->map(fn (int $count, string $name) => ['name' => $name, 'count' => $count])
                ->values(),
            'platformBreakdown' => $platformBreakdown,
            'yearBreakdown' => $yearBreakdown,
            'actorBreakdown' => collect($actorMap)->take(5)->values(),
            'monthlyActivity' => $monthlyActivity,
        ]);
    }
}
