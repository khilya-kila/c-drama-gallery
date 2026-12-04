<?php

namespace App\Models;

use App\Support\MediaHelper;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Drama extends Model
{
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

    protected function casts(): array
    {
        return [
            'release_year' => 'integer',
            'total_episodes' => 'integer',
            'poster_palette' => 'array',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public function genres(): BelongsToMany
    {
        return $this->belongsToMany(Genre::class)->orderBy('name');
    }

    public function actors(): BelongsToMany
    {
        return $this->belongsToMany(Actor::class)
            ->withPivot(['character_name', 'role_type'])
            ->withTimestamps();
    }

    public function libraryEntries(): HasMany
    {
        return $this->hasMany(LibraryEntry::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function scrapbookEntries(): HasMany
    {
        return $this->hasMany(ScrapbookEntry::class);
    }

    public function quotes(): HasMany
    {
        return $this->hasMany(Quote::class);
    }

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
     */
    public function scopeInUserLibrary(Builder $query, int $userId): void
    {
        $query->whereHas('libraryEntries', fn (Builder $q) => $q->where('user_id', $userId));
    }
}
