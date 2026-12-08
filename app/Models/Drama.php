<?php

namespace App\Models;

use App\Support\MediaHelper;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\Pivot;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int|null $created_by_user_id
 * @property string $english_title
 * @property string|null $original_title
 * @property string|null $chinese_title
 * @property string|null $poster_path
 * @property string|null $banner_path
 * @property string|null $synopsis
 * @property int|null $release_year
 * @property string|null $setting
 * @property string|null $director
 * @property string|null $platform
 * @property int|null $total_episodes
 * @property array{from?: string, via?: string, to?: string, accent?: string}|null $poster_palette
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read (Pivot&object{character_name: string|null, role_type: string|null})|null $pivot
 */
class Drama extends Model
{
    /** @use HasFactory<Factory<self>> */
    use HasFactory;

    public const STATUSES = [
        'watching',
        'completed',
        'plan_to_watch',
    ];

    public const SETTINGS = [
        'Historical',
        'Modern',
    ];

    public const DEFAULT_PALETTE = [
        'from' => '#2C1824',
        'via' => '#4E2A3C',
        'to' => '#180D14',
        'accent' => '#F4B8C9',
    ];

    protected $fillable = [
        'created_by_user_id',
        'english_title',
        'original_title',
        'chinese_title',
        'poster_path',
        'banner_path',
        'synopsis',
        'release_year',
        'setting',
        'director',
        'platform',
        'total_episodes',
        'poster_palette',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'release_year' => 'integer',
            'total_episodes' => 'integer',
            'poster_palette' => 'array',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    /**
     * @return BelongsToMany<Genre, $this>
     */
    public function genres(): BelongsToMany
    {
        return $this->belongsToMany(Genre::class)->orderBy('name');
    }

    /**
     * @return BelongsToMany<Actor, $this>
     */
    public function actors(): BelongsToMany
    {
        return $this->belongsToMany(Actor::class)
            ->withPivot(['character_name', 'role_type'])
            ->withTimestamps();
    }

    /**
     * @return HasMany<LibraryEntry, $this>
     */
    public function libraryEntries(): HasMany
    {
        return $this->hasMany(LibraryEntry::class);
    }

    /**
     * @return HasMany<Review, $this>
     */
    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    /**
     * @return HasMany<ScrapbookEntry, $this>
     */
    public function scrapbookEntries(): HasMany
    {
        return $this->hasMany(ScrapbookEntry::class);
    }

    /**
     * @return HasMany<Quote, $this>
     */
    public function quotes(): HasMany
    {
        return $this->hasMany(Quote::class);
    }

    /**
     * @return HasMany<Ost, $this>
     */
    public function osts(): HasMany
    {
        return $this->hasMany(Ost::class);
    }

    public function posterUrl(): ?string
    {
        return MediaHelper::url($this->poster_path);
    }

    public function bannerUrl(): ?string
    {
        return MediaHelper::url($this->banner_path);
    }

    /**
     * Scope dramas to those present in the given user's library.
     *
     * @param  Builder<self>  $query
     */
    public function scopeInUserLibrary(Builder $query, int $userId): void
    {
        $query->whereHas('libraryEntries', fn (Builder $q) => $q->where('user_id', $userId));
    }
}
