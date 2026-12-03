<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LibraryEntry extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'drama_id',
        'status',
        'watched_episodes',
        'is_favorite',
        'personal_notes',
    ];

    protected function casts(): array
    {
        return [
            'watched_episodes' => 'integer',
            'is_favorite' => 'boolean',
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
}
