<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreActorPhotoRequest;
use App\Http\Requests\UpdateActorPhotoLayoutRequest;
use App\Http\Requests\UpdateActorPhotoRequest;
use App\Models\Actor;
use App\Models\ActorPhoto;
use App\Support\MediaHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;

class ActorPhotoController extends Controller
{
    public function store(StoreActorPhotoRequest $request, Actor $actor): RedirectResponse
    {
        $validated = $request->validated();
        $captions = $validated['captions'] ?? [];
        $layoutSizes = $validated['layout_sizes'] ?? [];
        $nextSort = ((int) $actor->photos()->max('sort_order')) + 1;
        $addedCount = 0;

        foreach ($request->file('photos', []) as $index => $file) {
            $path = MediaHelper::storeUploaded($file, 'actors/gallery');
            $mediaType = ActorPhoto::detectMediaType($file);
            $rawCaption = isset($captions[$index]) ? trim((string) $captions[$index]) : '';
            $rawLayout = $layoutSizes[$index] ?? 'portrait';
            $layoutSize = in_array($rawLayout, ActorPhoto::LAYOUT_SIZES, true) ? $rawLayout : 'portrait';

            $actor->photos()->create([
                'path' => $path,
                'media_type' => $mediaType,
                'caption' => $rawCaption !== '' ? $rawCaption : null,
                'layout_size' => $layoutSize,
                'sort_order' => $nextSort + $addedCount,
            ]);
            $addedCount++;
        }

        foreach ($validated['links'] ?? [] as $link) {
            $url = trim((string) ($link['url'] ?? ''));
            if ($url === '') {
                continue;
            }

            $mediaType = ActorPhoto::detectMediaTypeFromUrl($url, $link['media_type'] ?? null);
            $rawCaption = isset($link['caption']) ? trim((string) $link['caption']) : '';
            $rawLayout = $link['layout_size'] ?? 'portrait';
            $layoutSize = in_array($rawLayout, ActorPhoto::LAYOUT_SIZES, true) ? $rawLayout : 'portrait';

            $actor->photos()->create([
                'path' => $url,
                'media_type' => $mediaType,
                'caption' => $rawCaption !== '' ? $rawCaption : null,
                'layout_size' => $layoutSize,
                'sort_order' => $nextSort + $addedCount,
            ]);
            $addedCount++;
        }

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $addedCount === 1
                ? "Added media to {$actor->name}'s gallery ♡"
                : "Added {$addedCount} items to {$actor->name}'s gallery ♡",
        ]);

        return back();
    }

    public function update(UpdateActorPhotoRequest $request, Actor $actor, ActorPhoto $photo): RedirectResponse
    {
        abort_unless($photo->actor_id === $actor->id, 404);

        $validated = $request->validated();
        $path = $photo->path;
        $mediaType = $photo->media_type ?: 'image';

        if ($request->hasFile('photo')) {
            $file = $request->file('photo');
            MediaHelper::deleteStored($path);
            $path = MediaHelper::storeUploaded($file, 'actors/gallery');
            $mediaType = ActorPhoto::detectMediaType($file);
        } elseif (! empty($validated['photo_url'])) {
            $newUrl = trim((string) $validated['photo_url']);
            MediaHelper::deleteStored($path);
            $path = $newUrl;
            $mediaType = ActorPhoto::detectMediaTypeFromUrl($newUrl, $validated['media_type'] ?? null);
        } elseif (isset($validated['media_type']) && in_array($validated['media_type'], ActorPhoto::MEDIA_TYPES, true)) {
            $mediaType = $validated['media_type'];
        }

        $caption = array_key_exists('caption', $validated)
            ? (trim((string) $validated['caption']) !== '' ? trim((string) $validated['caption']) : null)
            : $photo->caption;

        $layoutSize = $validated['layout_size'] ?? $photo->layout_size ?? 'portrait';

        $photo->update([
            'path' => $path,
            'media_type' => $mediaType,
            'caption' => $caption,
            'layout_size' => $layoutSize,
        ]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "Updated gallery item for \"{$actor->name}\" ♡",
        ]);

        return back();
    }

    public function updateLayout(UpdateActorPhotoLayoutRequest $request, Actor $actor): RedirectResponse
    {
        $items = $request->validated('items', []);

        DB::transaction(function () use ($actor, $items) {
            foreach (array_values($items) as $index => $item) {
                $actor->photos()
                    ->whereKey($item['id'])
                    ->update([
                        'sort_order' => $index,
                        'layout_size' => $item['layout_size'],
                    ]);
            }
        });

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "Saved gallery layout for \"{$actor->name}\" ♡",
        ]);

        return back();
    }

    public function setAsProfile(Actor $actor, ActorPhoto $photo): RedirectResponse
    {
        abort_unless($photo->actor_id === $actor->id, 404);

        if ($photo->isVideo()) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => 'Videos cannot be set as the main profile photo.',
            ]);

            return back(status: 303)->withErrors([
                'photo' => 'Videos cannot be set as the main profile photo.',
            ]);
        }

        $newAvatarPath = null;
        if ($photo->isExternalUrl()) {
            $newAvatarPath = $photo->path;
        } elseif (Storage::disk('public')->exists($photo->path)) {
            $extension = pathinfo($photo->path, PATHINFO_EXTENSION);
            $suffix = $extension !== '' ? ".{$extension}" : '';
            $targetPath = 'actors/'.Str::random(40).$suffix;

            if (Storage::disk('public')->copy($photo->path, $targetPath)) {
                $newAvatarPath = $targetPath;
            }
        }

        if ($newAvatarPath !== null) {
            MediaHelper::deleteStored($actor->avatar_path);
            $actor->update([
                'avatar_path' => $newAvatarPath,
                'avatar_position' => Actor::normalizeAvatarPosition(null),
            ]);
        }

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "Updated \"{$actor->name}\" profile photo ♡",
        ]);

        return back();
    }

    public function destroy(Actor $actor, ActorPhoto $photo): RedirectResponse
    {
        abort_unless($photo->actor_id === $actor->id, 404);

        MediaHelper::deleteStored($photo->path);
        $photo->delete();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "Removed item from {$actor->name}'s gallery.",
        ]);

        return back();
    }
}
