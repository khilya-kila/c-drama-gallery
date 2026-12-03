<?php

namespace App\Support;

use App\Models\LibraryEntry;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

class DramaLibraryQuery
{
    /**
     * @param  array{
     *     q?: string|null,
     *     status?: string|null,
     *     setting?: string|null,
     *     genres?: array<int, string>,
     *     platform?: string|null,
     *     year?: string|int|null,
     *     favorites?: bool,
     *     sort?: string|null
     * }  $filters
     * @return Builder<LibraryEntry>
     */
    public static function build(User $user, array $filters = []): Builder
    {
        $query = LibraryEntry::query()
            ->select('library_entries.*')
            ->join('dramas', 'dramas.id', '=', 'library_entries.drama_id')
            ->where('library_entries.user_id', $user->id)
            ->with(['drama.genres', 'drama.actors']);

        $searchTerm = trim((string) ($filters['q'] ?? ''));
        if ($searchTerm !== '') {
            $escaped = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], Str::lower($searchTerm));
            $like = "%{$escaped}%";

            $query->whereHas('drama', function (Builder $dramaQuery) use ($like): void {
                $dramaQuery->where(function (Builder $q) use ($like): void {
                    $q->whereRaw("LOWER(dramas.english_title) LIKE ? ESCAPE '!'", [$like])
                        ->orWhereRaw("LOWER(COALESCE(dramas.original_title, '')) LIKE ? ESCAPE '!'", [$like])
                        ->orWhereRaw("LOWER(COALESCE(dramas.chinese_title, '')) LIKE ? ESCAPE '!'", [$like])
                        ->orWhereRaw("LOWER(COALESCE(dramas.setting, '')) LIKE ? ESCAPE '!'", [$like])
                        ->orWhereRaw("LOWER(COALESCE(dramas.platform, '')) LIKE ? ESCAPE '!'", [$like])
                        ->orWhereHas('genres', function (Builder $genreQuery) use ($like): void {
                            $genreQuery->whereRaw("LOWER(genres.name) LIKE ? ESCAPE '!'", [$like]);
                        })
                        ->orWhereHas('actors', function (Builder $actorQuery) use ($like): void {
                            $actorQuery->where(function (Builder $aq) use ($like): void {
                                $aq->whereRaw("LOWER(actors.name) LIKE ? ESCAPE '!'", [$like])
                                    ->orWhereRaw("LOWER(COALESCE(actors.chinese_name, '')) LIKE ? ESCAPE '!'", [$like])
                                    ->orWhereRaw("LOWER(COALESCE(actor_drama.character_name, '')) LIKE ? ESCAPE '!'", [$like]);
                            });
                        });
                });
            });
        }

        $status = (string) ($filters['status'] ?? 'all');
        if ($status !== '' && $status !== 'all') {
            $query->where('library_entries.status', $status);
        }

        $setting = (string) ($filters['setting'] ?? 'all');
        if ($setting !== '' && $setting !== 'all') {
            $query->whereRaw('LOWER(dramas.setting) = ?', [Str::lower($setting)]);
        }

        $genres = array_values(array_filter(array_map('trim', $filters['genres'] ?? [])));
        foreach ($genres as $genreName) {
            $query->whereHas('drama.genres', function (Builder $genreQuery) use ($genreName): void {
                $genreQuery->whereRaw('LOWER(genres.name) = ?', [Str::lower($genreName)]);
            });
        }

        $platform = (string) ($filters['platform'] ?? 'all');
        if ($platform !== '' && $platform !== 'all') {
            $query->whereRaw("LOWER(COALESCE(dramas.platform, '')) = ?", [Str::lower($platform)]);
        }

        $year = $filters['year'] ?? null;
        if ($year !== null && $year !== '' && $year !== 'all') {
            $query->where('dramas.release_year', (int) $year);
        }

        if (! empty($filters['favorites'])) {
            $query->where('library_entries.is_favorite', true);
        }

        $sort = (string) ($filters['sort'] ?? 'recently_added');
        match ($sort) {
            'title_asc' => $query->orderBy('dramas.english_title')->orderByDesc('library_entries.id'),
            'title_desc' => $query->orderByDesc('dramas.english_title')->orderByDesc('library_entries.id'),
            'year_desc' => $query->orderByRaw('dramas.release_year IS NULL ASC')
                ->orderByDesc('dramas.release_year')
                ->orderBy('dramas.english_title'),
            'year_asc' => $query->orderByRaw('dramas.release_year IS NULL ASC')
                ->orderBy('dramas.release_year')
                ->orderBy('dramas.english_title'),
            'episodes_desc' => $query->orderByRaw('dramas.total_episodes IS NULL ASC')
                ->orderByDesc('dramas.total_episodes')
                ->orderBy('dramas.english_title'),
            'episodes_asc' => $query->orderByRaw('dramas.total_episodes IS NULL ASC')
                ->orderBy('dramas.total_episodes')
                ->orderBy('dramas.english_title'),
            default => $query->orderByDesc('library_entries.id'),
        };

        return $query;
    }
}
