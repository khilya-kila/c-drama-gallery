<?php

namespace App\Concerns;

use App\Support\MediaHelper;

trait HasAvatar
{
    public const DEFAULT_AVATAR_POSITION = [
        'x' => 50.0,
        'y' => 50.0,
        'zoom' => 1.0,
    ];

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
