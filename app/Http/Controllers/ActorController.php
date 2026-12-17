<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreActorRequest;
use App\Http\Requests\UpdateActorRequest;
use App\Models\Actor;
use App\Models\ActorPhoto;
use App\Support\DiaryPresenter;
use App\Support\MediaHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ActorController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $favoriteIds = $user->favoriteActors()->pluck('actors.id');
        $inLibrary = fn ($query) => $query->inUserLibrary($user->id);

        $actors = Actor::query()
            ->withCount(['dramas' => $inLibrary, 'photos'])
            ->with(['dramas' => $inLibrary, 'photos'])
            ->orderBy('name')
            ->get()
            ->map(fn (Actor $actor) => DiaryPresenter::actor($actor, $favoriteIds, withDramas: true))
            ->values();

        return Inertia::render('Actors', [
            'actors' => $actors,
        ]);
    }

    public function show(Request $request, Actor $actor): Response
    {
        $user = $request->user();
        $favoriteIds = $user->favoriteActors()->pluck('actors.id');
        $actor->load([
            'dramas' => fn ($query) => $query->inUserLibrary($user->id),
            'photos',
        ]);

        return Inertia::render('actors/Show', [
            'actor' => DiaryPresenter::actor($actor, $favoriteIds, withDramas: true),
        ]);
    }

    public function store(StoreActorRequest $request): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validated();

        $avatarPath = $request->hasFile('avatar')
            ? MediaHelper::storeUploaded($request->file('avatar'), 'actors')
            : null;
        $avatarPosition = $avatarPath
            ? Actor::normalizeAvatarPosition($validated['avatar_position'] ?? null)
            : null;

        $actor = Actor::create([
            'created_by_user_id' => $user->id,
            'name' => $validated['name'],
            'chinese_name' => $validated['chinese_name'] ?? null,
            'avatar_path' => $avatarPath,
            'avatar_position' => $avatarPosition,
            'nationality' => $validated['nationality'] ?? null,
            'birth_date' => $validated['birth_date'] ?? null,
            'bio' => $validated['bio'] ?? null,
        ]);

        if ($validated['is_favorite'] ?? false) {
            $user->favoriteActors()->syncWithoutDetaching([$actor->id]);
        }

        $this->storeGalleryPhotos($request, $actor, $validated['gallery_links'] ?? []);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "Added actor \"{$actor->name}\" ♡",
        ]);

        return back();
    }

    public function update(UpdateActorRequest $request, Actor $actor): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validated();

        $avatar = MediaHelper::resolveAvatarUpdate(
            $request,
            $actor->avatar_path,
            $actor->avatar_position,
            $validated,
            'actors',
        );

        $actor->update([
            'name' => $validated['name'],
            'chinese_name' => $validated['chinese_name'] ?? null,
            'avatar_path' => $avatar['avatar_path'],
            'avatar_position' => $avatar['avatar_position'],
            'nationality' => $validated['nationality'] ?? null,
            'birth_date' => $validated['birth_date'] ?? null,
            'bio' => $validated['bio'] ?? null,
        ]);

        if ($validated['is_favorite'] ?? false) {
            $user->favoriteActors()->syncWithoutDetaching([$actor->id]);
        } else {
            $user->favoriteActors()->detach($actor->id);
        }

        $removePhotoIds = $validated['remove_photo_ids'] ?? [];
        if (count($removePhotoIds) > 0) {
            $photosToRemove = $actor->photos()->whereIn('id', $removePhotoIds)->get();
            foreach ($photosToRemove as $photo) {
                MediaHelper::deleteStored($photo->path);
                $photo->delete();
            }
        }

        $this->storeGalleryPhotos($request, $actor, $validated['gallery_links'] ?? []);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "Updated \"{$actor->name}\" ♡",
        ]);

        return back();
    }

    public function toggleFavorite(Request $request, Actor $actor): RedirectResponse
    {
        $user = $request->user();
        $result = $user->favoriteActors()->toggle($actor->id);
        $isFavorite = count($result['attached']) > 0;

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $isFavorite
                ? "Added \"{$actor->name}\" to favorite actors ♡"
                : "Removed \"{$actor->name}\" from favorite actors.",
        ]);

        return back();
    }

    public function destroy(Request $request, Actor $actor): RedirectResponse
    {
        $name = $actor->name;
        $user = $request->user();

        $user->favoriteActors()->detach($actor->id);
        $actor->dramas()->detach();
        MediaHelper::deleteStored($actor->avatar_path);
        foreach ($actor->photos as $photo) {
            MediaHelper::deleteStored($photo->path);
        }
        $actor->delete();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "Deleted actor \"{$name}\".",
        ]);

        return to_route('actors.index');
    }

    /**
     * @param  array<int, string>  $links
     */
    private function storeGalleryPhotos(Request $request, Actor $actor, array $links = []): void
    {
        $files = $request->file('gallery_photos', []);
        $hasFiles = is_array($files) && count($files) > 0;
        $hasLinks = count($links) > 0;

        if (! $hasFiles && ! $hasLinks) {
            return;
        }

        $nextSort = ((int) $actor->photos()->max('sort_order')) + 1;
        $offset = 0;

        if ($hasFiles) {
            foreach ($files as $file) {
                $actor->photos()->create([
                    'path' => MediaHelper::storeUploaded($file, 'actors/gallery'),
                    'media_type' => ActorPhoto::detectMediaType($file),
                    'layout_size' => 'portrait',
                    'sort_order' => $nextSort + $offset,
                ]);
                $offset++;
            }
        }

        foreach ($links as $url) {
            $trimmed = trim($url);
            if ($trimmed === '') {
                continue;
            }
            $actor->photos()->create([
                'path' => $trimmed,
                'media_type' => ActorPhoto::detectMediaTypeFromUrl($trimmed),
                'layout_size' => 'portrait',
                'sort_order' => $nextSort + $offset,
            ]);
            $offset++;
        }
    }
}
