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
 * @property string $english_line
 * @property string|null $chinese_line
 * @property string|null $speaker
 * @property int|null $episode_number
 * @property bool $is_favorite
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class Quote extends Model
{
    /** @use HasFactory<Factory<self>> */
    use HasFactory;

    protected $fillable = [
        'user_id',
        'drama_id',
        'english_line',
        'chinese_line',
        'speaker',
        'episode_number',
        'is_favorite',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'episode_number' => 'integer',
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
