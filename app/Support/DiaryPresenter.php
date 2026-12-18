<?php

namespace App\Support;

use App\Models\Actor;
use App\Models\ActorPhoto;
use App\Models\Drama;
use App\Models\DramaSetting;
use App\Models\Genre;
use App\Models\LibraryEntry;
use App\Models\Ost;
use App\Models\Platform;
use App\Models\Quote;
use App\Models\Review;
use App\Models\ScrapbookBook;
use App\Models\ScrapbookEntry;
use App\Models\ScrapbookPage;
use Illuminate\Support\Collection;

class DiaryPresenter
{
    /**
     * @return array<string, mixed>
     */
    public static function genre(Genre $genre): array
    {
        return [
            'id' => $genre->id,
            'name' => $genre->name,
            'slug' => $genre->slug,
            'dramasCount' => $genre->dramas_count ?? null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function dramaSetting(DramaSetting $setting, ?int $dramasCount = null): array
    {
        return [
            'id' => $setting->id,
            'name' => $setting->name,
            'slug' => $setting->slug,
            'dramasCount' => $dramasCount,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function platform(Platform $platform, ?int $dramasCount = null): array
    {
        return [
            'id' => $platform->id,
            'name' => $platform->name,
            'slug' => $platform->slug,
            'dramasCount' => $dramasCount,
        ];
    }

    /**
     * @param  Collection<int, int>|array<int, int>  $favoriteActorIds
     * @return array<string, mixed>
     */
    public static function actor(Actor $actor, Collection|array $favoriteActorIds = [], bool $withDramas = false): array
    {
        $favoriteIds = $favoriteActorIds instanceof Collection
            ? $favoriteActorIds->all()
            : $favoriteActorIds;

        $data = [
            'id' => $actor->id,
            'name' => $actor->name,
            'chineseName' => $actor->chinese_name,
            'avatarUrl' => $actor->avatarUrl(),
            'avatarPosition' => $actor->avatarPosition(),
            'nationality' => $actor->nationality,
            'birthDate' => $actor->birth_date?->format('Y-m-d'),
            'bio' => $actor->bio,
            'isFavorite' => in_array($actor->id, $favoriteIds, true),
            'dramasCount' => $actor->dramas_count ?? ($actor->relationLoaded('dramas') ? $actor->dramas->count() : 0),
            'photosCount' => $actor->photos_count ?? ($actor->relationLoaded('photos') ? $actor->photos->count() : 0),
        ];

        if ($actor->relationLoaded('photos')) {
            $data['photos'] = $actor->photos->map(fn (ActorPhoto $photo) => [
                'id' => $photo->id,
                'url' => $photo->url(),
                'mediaType' => $photo->media_type ?: 'image',
                'caption' => $photo->caption,
                'layoutSize' => $photo->layout_size ?: 'portrait',
            ])->values()->all();
        }

        if ($withDramas && $actor->relationLoaded('dramas')) {
            $data['dramas'] = $actor->dramas->map(fn (Drama $drama) => [
                'id' => $drama->id,
                'title' => $drama->english_title,
                'chineseTitle' => $drama->chinese_title ?? $drama->original_title,
                'year' => $drama->release_year,
                'posterUrl' => $drama->posterUrl(),
                'characterName' => $drama->pivot?->character_name,
                'roleType' => $drama->pivot?->role_type,
            ])->values()->all();
        }

        return $data;
    }

    /**
     * @return array<string, mixed>
     */
    public static function dramaFromEntry(LibraryEntry $entry, bool $withDetails = false): array
    {
        $drama = $entry->drama;

        $genres = $drama->relationLoaded('genres')
            ? $drama->genres->map(fn (Genre $genre) => self::genre($genre))->values()->all()
            : [];

        $cast = $drama->relationLoaded('actors')
            ? $drama->actors->map(fn (Actor $actor) => [
                'id' => $actor->id,
                'name' => $actor->name,
                'chineseName' => $actor->chinese_name,
                'avatarUrl' => $actor->avatarUrl(),
                'avatarPosition' => $actor->avatarPosition(),
                'characterName' => $actor->pivot?->character_name,
                'roleType' => $actor->pivot->role_type ?? 'lead',
            ])->values()->all()
            : [];

        $data = [
            'id' => $drama->id,
            'libraryEntryId' => $entry->id,
            'title' => $drama->english_title,
            'englishTitle' => $drama->english_title,
            'originalTitle' => $drama->original_title,
            'chineseTitle' => $drama->chinese_title ?: $drama->original_title,
            'rawChineseTitle' => $drama->chinese_title,
            'posterUrl' => $drama->posterUrl(),
            'bannerUrl' => $drama->bannerUrl(),
            'synopsis' => $drama->synopsis,
            'year' => $drama->release_year,
            'releaseYear' => $drama->release_year,
            'setting' => $drama->setting,
            'director' => $drama->director,
            'platform' => $drama->platform,
            'episodes' => $drama->total_episodes,
            'totalEpisodes' => $drama->total_episodes,
            'watchedEpisodes' => $entry->watched_episodes,
            'status' => $entry->status,
            'isFavorite' => $entry->is_favorite,
            'personalNotes' => $entry->personal_notes,
            'note' => $entry->personal_notes,
            'genres' => array_map(fn (array $genre) => $genre['name'], $genres),
            'genreItems' => $genres,
            'cast' => $cast,
            'posterPalette' => $drama->poster_palette ?: Drama::DEFAULT_PALETTE,
            'addedAtLabel' => $entry->updated_at?->diffForHumans() ?? 'Recently',
            'addedOrder' => $entry->id,
        ];

        if ($withDetails) {
            $data['createdAt'] = $entry->created_at?->toDateString();
        }

        return $data;
    }

    /**
     * @return array<string, mixed>
     */
    public static function review(Review $review): array
    {
        $drama = $review->drama;
        $entryStatus = $drama?->relationLoaded('libraryEntries')
            ? $drama->libraryEntries->first()?->status
            : null;

        return [
            'id' => $review->id,
            'dramaId' => $review->drama_id,
            'dramaTitle' => $drama->english_title ?? 'Unknown Drama',
            'chineseTitle' => $drama?->chinese_title ?: $drama?->original_title,
            'status' => $entryStatus ?? 'completed',
            'posterUrl' => $drama?->posterUrl(),
            'headline' => $review->headline,
            'content' => $review->content,
            'moodTag' => $review->mood_tag,
            'entryDate' => $review->entry_date?->format('Y-m-d'),
            'entryDateLabel' => $review->entry_date?->format('d M Y') ?? $review->created_at?->format('d M Y'),
            'genres' => $drama?->relationLoaded('genres')
                ? $drama->genres->pluck('name')->values()->all()
                : [],
            'stills' => $review->stillUrls(),
            'rawStills' => $review->stills ?? [],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function scrapbookBook(ScrapbookBook $book): array
    {
        return [
            'id' => $book->id,
            'dramaId' => $book->drama_id,
            'dramaTitle' => $book->drama?->english_title,
            'dramaChineseTitle' => $book->drama?->chinese_title ?: $book->drama?->original_title,
            'title' => $book->title,
            'subtitle' => $book->subtitle,
            'coverTheme' => $book->cover_theme ?: 'rose-linen',
            'pages' => $book->relationLoaded('pages')
                ? $book->pages->map(fn (ScrapbookPage $page) => self::scrapbookPage($page))->values()->all()
                : [],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function scrapbookPage(ScrapbookPage $page): array
    {
        return [
            'id' => $page->id,
            'scrapbookBookId' => $page->scrapbook_book_id,
            'pageNumber' => $page->page_number,
            'title' => $page->title,
            'paperTheme' => $page->paper_theme ?: 'cream-paper',
            'items' => $page->items ?? [],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function scrapbook(ScrapbookEntry $entry): array
    {
        return [
            'id' => $entry->id,
            'dramaId' => $entry->drama_id,
            'dramaTitle' => $entry->drama?->english_title,
            'chineseTitle' => $entry->drama?->chinese_title ?: $entry->drama?->original_title,
            'title' => $entry->title,
            'caption' => $entry->caption,
            'imageUrl' => $entry->imageUrl(),
            'rawImagePath' => $entry->image_path,
            'layoutSize' => $entry->layout_size ?: 'standard',
            'moodTag' => $entry->mood_tag,
            'pinnedDate' => $entry->pinned_date?->format('Y-m-d'),
            'pinnedDateLabel' => $entry->pinned_date?->format('d M Y') ?? $entry->created_at?->format('d M Y'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function quote(Quote $quote): array
    {
        return [
            'id' => $quote->id,
            'dramaId' => $quote->drama_id,
            'dramaTitle' => $quote->drama?->english_title,
            'dramaChineseTitle' => $quote->drama?->chinese_title ?: $quote->drama?->original_title,
            'englishLine' => $quote->english_line,
            'chineseLine' => $quote->chinese_line,
            'speaker' => $quote->speaker,
            'episodeNumber' => $quote->episode_number,
            'isFavorite' => $quote->is_favorite,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function ost(Ost $ost): array
    {
        $spotify = SpotifyUrl::parse($ost->external_url);
        $entryType = $ost->entry_type ?: 'track';
        if ($spotify !== null && in_array($spotify['type'], ['playlist', 'album'], true)) {
            $entryType = 'playlist';
        }

        return [
            'id' => $ost->id,
            'dramaId' => $ost->drama_id,
            'dramaTitle' => $ost->drama?->english_title,
            'dramaChineseTitle' => $ost->drama?->chinese_title ?: $ost->drama?->original_title,
            'entryType' => $entryType,
            'title' => $ost->title,
            'chineseTitle' => $ost->chinese_title,
            'artist' => $ost->artist,
            'mood' => $ost->mood,
            'lyricsSnippet' => $ost->lyrics_snippet,
            'externalUrl' => $ost->external_url,
            'spotifyEmbedUrl' => $spotify['embedUrl'] ?? null,
            'spotifyType' => $spotify['type'] ?? null,
            'spotifyId' => $spotify['id'] ?? null,
            'isFavorite' => $ost->is_favorite,
        ];
    }
}
