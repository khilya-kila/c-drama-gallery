<?php

namespace App\Support;

use App\Models\Actor;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class MediaHelper
{
    public static function url(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        if (Str::startsWith($path, ['http://', 'https://', '/'])) {
            return $path;
        }

        return '/storage/'.ltrim($path, '/');
    }

    public static function storeUploaded(UploadedFile $file, string $directory): string
    {
        $path = $file->store($directory, 'public');

        if ($path === false) {
            throw new \RuntimeException("Failed to store uploaded file in [{$directory}].");
        }

        return $path;
    }

    public static function deleteStored(?string $path): void
    {
        if (! $path || Str::startsWith($path, ['http://', 'https://', '/'])) {
            return;
        }

        if (Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }

    /**
     * Resolve updated avatar storage path and normalized framing position for a request.
     *
     * @param  array<string, mixed>|null  $currentPosition
     * @param  array<string, mixed>  $validated
     * @return array{avatar_path: string|null, avatar_position: array{x: float, y: float, zoom: float}|array<string, mixed>|null}
     */
    public static function resolveAvatarUpdate(
        Request $request,
        ?string $currentPath,
        ?array $currentPosition,
        array $validated,
        string $directory,
    ): array {
        $avatarPath = $currentPath;
        $avatarPosition = $currentPosition;
        $avatarModel = match ($directory) {
            'actors' => Actor::class,
            'avatars' => User::class,
            default => throw new \InvalidArgumentException("Unsupported avatar directory [{$directory}]."),
        };

        if ($request->boolean('remove_avatar')) {
            self::deleteStored($avatarPath);
            $avatarPath = null;
            $avatarPosition = null;
        }

        if ($request->hasFile('avatar')) {
            self::deleteStored($avatarPath);
            $avatarPath = self::storeUploaded($request->file('avatar'), $directory);
            $avatarPosition = $avatarModel::normalizeAvatarPosition($validated['avatar_position'] ?? null);
        } elseif (! empty($validated['avatar_url'])) {
            self::deleteStored($avatarPath);
            $avatarPath = trim((string) $validated['avatar_url']);
            $avatarPosition = $avatarModel::normalizeAvatarPosition($validated['avatar_position'] ?? null);
        } elseif ($avatarPath && array_key_exists('avatar_position', $validated)) {
            $avatarPosition = $avatarModel::normalizeAvatarPosition($validated['avatar_position']);
        }

        return [
            'avatar_path' => $avatarPath,
            'avatar_position' => $avatarPosition,
        ];
    }
}
