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
 * @property int|null $drama_id
 * @property string $title
 * @property string|null $caption
 * @property string|null $image_path
 * @property string $layout_size
 * @property string|null $mood_tag
 * @property Carbon|null $pinned_date
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class ScrapbookEntry extends Model
{
    /** @use HasFactory<Factory<self>> */
    use HasFactory;

    public const LAYOUT_SIZES = ['standard', 'wide', 'tall', 'square'];

    protected $fillable = [
        'user_id',
        'drama_id',
        'title',
        'caption',
        'image_path',
        'layout_size',
        'mood_tag',
        'pinned_date',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'pinned_date' => 'date:Y-m-d',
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

    public function imageUrl(): ?string
    {
        return MediaHelper::url($this->image_path);
    }
}
