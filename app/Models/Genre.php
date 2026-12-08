<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property string $name
 * @property string $slug
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read int|null $dramas_count
 */
class Genre extends Model
{
    /** @use HasFactory<Factory<self>> */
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

    /**
     * @return BelongsToMany<Drama, $this>
     */
    public function dramas(): BelongsToMany
    {
        return $this->belongsToMany(Drama::class);
    }
}
