<?php

namespace App\Models;

use App\Support\MediaHelper;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ScrapbookEntry extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'drama_id',
        'title',
        'caption',
        'image_path',
        'mood_tag',
        'pinned_date',
    ];

    protected function casts(): array
    {
        return [
            'pinned_date' => 'date:Y-m-d',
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

    public function imageUrl(): ?string
    {
        return MediaHelper::url($this->image_path);
    }
}
