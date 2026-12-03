<?php

namespace App\Models;

use App\Support\MediaHelper;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Review extends Model
{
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

    protected function casts(): array
    {
        return [
            'entry_date' => 'date:Y-m-d',
            'stills' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function drama(): BelongsTo
    {
        return $this->belongsTo(Drama::class);
    }

    /**
     * @return list<string>
     */
    public function stillUrls(): array
    {
        return collect($this->stills ?? [])
            ->map(fn (?string $path) => MediaHelper::url($path))
            ->filter()
            ->values()
            ->all();
    }
}
