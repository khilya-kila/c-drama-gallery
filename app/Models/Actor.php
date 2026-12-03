<?php

namespace App\Models;

use App\Support\MediaHelper;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Actor extends Model
{
    use HasFactory;

    protected $fillable = [
        'created_by_user_id',
        'name',
        'chinese_name',
        'avatar_path',
        'nationality',
        'birth_date',
        'bio',
    ];

    protected function casts(): array
    {
        return [
            'birth_date' => 'date:Y-m-d',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public function dramas(): BelongsToMany
    {
        return $this->belongsToMany(Drama::class)
            ->withPivot(['character_name', 'role_type'])
            ->withTimestamps();
    }

    public function favoritedByUsers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'actor_user_favorites')
            ->withTimestamps();
    }

    public function avatarUrl(): ?string
    {
        return MediaHelper::url($this->avatar_path);
    }
}
