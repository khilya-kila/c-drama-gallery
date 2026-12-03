<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Str;

class Genre extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
    ];

    protected static function booted(): void
    {
        static::saving(function (Genre $genre): void {
            if (! $genre->slug || $genre->isDirty('name')) {
                $genre->slug = Str::slug($genre->name);
            }
        });
    }

    public function dramas(): BelongsToMany
    {
        return $this->belongsToMany(Drama::class);
    }
}
