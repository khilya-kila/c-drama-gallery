<?php

namespace App\Models;

use App\Support\MediaHelper;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property int $actor_id
 * @property string $path
 * @property string $media_type
 * @property string|null $caption
 * @property string $layout_size
 * @property int $sort_order
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class ActorPhoto extends Model
{
    /** @use HasFactory<Factory<self>> */
    use HasFactory;

    public const MEDIA_TYPES = [
        'image',
        'video',
    ];

    public const LAYOUT_SIZES = [
        'portrait',
        'square',
        'landscape',
        'featured',
        'banner',
    ];

    protected $fillable = [
        'actor_id',
        'path',
        'media_type',
        'caption',
        'layout_size',
        'sort_order',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Actor, $this>
     */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(Actor::class);
    }

    public function url(): ?string
    {
        return MediaHelper::url($this->path);
    }

    public function isVideo(): bool
    {
        return $this->media_type === 'video';
    }

    public static function detectMediaType(UploadedFile $file): string
    {
        $mime = strtolower((string) $file->getMimeType());
        if (Str::startsWith($mime, 'video/')) {
            return 'video';
        }

        $extension = strtolower($file->getClientOriginalExtension());
        if (in_array($extension, ['mp4', 'webm', 'mov', 'm4v'], true)) {
            return 'video';
        }

        return 'image';
    }

    public static function detectMediaTypeFromUrl(string $url, ?string $explicitType = null): string
    {
        if (in_array($explicitType, self::MEDIA_TYPES, true)) {
            return $explicitType;
        }

        $path = (string) parse_url($url, PHP_URL_PATH);
        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        return in_array($extension, ['mp4', 'webm', 'mov', 'm4v'], true) ? 'video' : 'image';
    }

    public function isExternalUrl(): bool
    {
        return Str::startsWith($this->path, ['http://', 'https://']);
    }
}
