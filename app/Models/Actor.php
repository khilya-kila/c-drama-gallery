<?php

namespace App\Models;

use App\Support\MediaHelper;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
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
    use HasFactory;

    public const DEFAULT_AVATAR_POSITION = [
        'x' => 50.0,
        'y' => 50.0,
        'zoom' => 1.0,
    ];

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

    public function avatarUrl(): ?string
    {
        return MediaHelper::url($this->avatar_path);
    }

    /**
     * @return array<string, list<string>>
     */
    public static function avatarPositionRules(): array
    {
        return [
            'avatar_position' => ['nullable', 'array'],
            'avatar_position.x' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'avatar_position.y' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'avatar_position.zoom' => ['nullable', 'numeric', 'min:1', 'max:3'],
        ];
    }

    /**
     * @param  array<string, mixed>|null  $position
     * @return array{x: float, y: float, zoom: float}
     */
    public static function normalizeAvatarPosition(?array $position): array
    {
        $x = is_numeric($position['x'] ?? null)
            ? (float) $position['x']
            : self::DEFAULT_AVATAR_POSITION['x'];
        $y = is_numeric($position['y'] ?? null)
            ? (float) $position['y']
            : self::DEFAULT_AVATAR_POSITION['y'];
        $zoom = is_numeric($position['zoom'] ?? null)
            ? (float) $position['zoom']
            : self::DEFAULT_AVATAR_POSITION['zoom'];

        return [
            'x' => round(max(0.0, min(100.0, $x)), 2),
            'y' => round(max(0.0, min(100.0, $y)), 2),
            'zoom' => round(max(1.0, min(3.0, $zoom)), 2),
        ];
    }

    /**
     * @return array{x: float, y: float, zoom: float}
     */
    public function avatarPosition(): array
    {
        return self::normalizeAvatarPosition($this->avatar_position);
    }
}
