<?php

namespace App\Models;

use App\Concerns\HasAvatar;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\Pivot;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int|null $created_by_user_id
 * @property string $name
 * @property string|null $chinese_name
 * @property string|null $avatar_path
 * @property array<string, mixed>|null $avatar_position
 * @property string|null $nationality
 * @property Carbon|null $birth_date
 * @property string|null $bio
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read int|null $dramas_count
 * @property-read (Pivot&object{character_name: string|null, role_type: string|null})|null $pivot
 */
class Actor extends Model
{
    /** @use HasFactory<Factory<self>> */
    use HasAvatar, HasFactory;

    protected $fillable = [
        'created_by_user_id',
        'name',
        'chinese_name',
        'avatar_path',
        'avatar_position',
        'nationality',
        'birth_date',
        'bio',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'birth_date' => 'date:Y-m-d',
            'avatar_position' => 'array',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    /**
     * @return BelongsToMany<Drama, $this>
     */
    public function dramas(): BelongsToMany
    {
        return $this->belongsToMany(Drama::class)
            ->withPivot(['character_name', 'role_type'])
            ->withTimestamps();
    }

    /**
     * @return BelongsToMany<User, $this>
     */
    public function favoritedByUsers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'actor_user_favorites')
            ->withTimestamps();
    }

    /**
     * @return HasMany<ActorPhoto, $this>
     */
    public function photos(): HasMany
    {
        return $this->hasMany(ActorPhoto::class)
            ->orderBy('sort_order')
            ->orderBy('id');
    }
}
