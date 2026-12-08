<?php

namespace App\Models;

use App\Support\MediaHelper;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $user_id
 * @property int $drama_id
 * @property string $headline
 * @property string $content
 * @property string|null $mood_tag
 * @property Carbon|null $entry_date
 * @property list<string>|null $stills
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class Review extends Model
{
    /** @use HasFactory<Factory<self>> */
    use HasFactory;

    protected $fillable = [
        'user_id',
        'drama_id',
        'headline',
        'content',
        'mood_tag',
        'entry_date',
        'stills',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'entry_date' => 'date:Y-m-d',
            'stills' => 'array',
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

    /**
     * @return list<string>
     */
    public function stillUrls(): array
    {
        return array_values(
            collect($this->stills ?? [])
                ->map(fn (?string $path) => MediaHelper::url($path))
                ->filter(fn (?string $url): bool => $url !== null)
                ->all(),
        );
    }
}
