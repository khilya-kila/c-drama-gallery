<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $user_id
 * @property int|null $drama_id
 * @property string $entry_type
 * @property string $title
 * @property string|null $chinese_title
 * @property string|null $artist
 * @property string|null $mood
 * @property string|null $lyrics_snippet
 * @property string|null $external_url
 * @property bool $is_favorite
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class Ost extends Model
{
    /** @use HasFactory<Factory<self>> */
    use HasFactory;

    protected $fillable = [
        'user_id',
        'drama_id',
        'entry_type',
        'title',
        'chinese_title',
        'artist',
        'mood',
        'lyrics_snippet',
        'external_url',
        'is_favorite',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_favorite' => 'boolean',
        ];
    }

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
}
