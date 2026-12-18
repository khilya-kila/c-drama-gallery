<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $user_id
 * @property int|null $drama_id
 * @property string $title
 * @property string|null $subtitle
 * @property string $cover_theme
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Collection<int, ScrapbookPage> $pages
 */
class ScrapbookBook extends Model
{
    /** @use HasFactory<Factory<self>> */
    use HasFactory;

    public const COVER_THEMES = [
        'rose-linen',
        'deep-plum',
        'jade-mist',
        'warm-parchment',
        'midnight-ink',
    ];

    protected $fillable = [
        'user_id',
        'drama_id',
        'title',
        'subtitle',
        'cover_theme',
    ];

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Drama, $this>
     */
    public function drama(): BelongsTo
    {
        return $this->belongsTo(Drama::class);
    }

    /**
     * @return HasMany<ScrapbookPage, $this>
     */
    public function pages(): HasMany
    {
        return $this->hasMany(ScrapbookPage::class)->orderBy('page_number')->orderBy('id');
    }
}
