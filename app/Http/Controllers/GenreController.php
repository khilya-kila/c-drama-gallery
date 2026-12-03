<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreGenreRequest;
use App\Http\Requests\UpdateGenreRequest;
use App\Models\Genre;
use App\Support\DiaryPresenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class GenreController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();

        $genres = Genre::query()
            ->withCount(['dramas' => function ($query) use ($user): void {
                $query->whereHas('libraryEntries', fn ($q) => $q->where('user_id', $user->id));
            }])
            ->orderBy('name')
            ->get()
            ->map(fn (Genre $genre) => DiaryPresenter::genre($genre))
            ->values();

        return Inertia::render('Genres', [
            'genres' => $genres,
        ]);
    }

    public function store(StoreGenreRequest $request): RedirectResponse
    {
        $name = $request->validated('name');

        $genre = Genre::create([
            'name' => $name,
            'slug' => Str::slug($name),
        ]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "Added genre \"{$genre->name}\" ♡",
        ]);

        return back();
    }

    public function update(UpdateGenreRequest $request, Genre $genre): RedirectResponse
    {
        $name = $request->validated('name');

        $genre->update([
            'name' => $name,
            'slug' => Str::slug($name),
        ]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "Updated genre to \"{$genre->name}\".",
        ]);

        return back();
    }

    public function destroy(Request $request, Genre $genre): RedirectResponse
    {
        $dramasCount = $genre->dramas()->count();

        if ($dramasCount > 0 && ! $request->boolean('force')) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => "\"{$genre->name}\" is still used by {$dramasCount} drama(s). Confirm force removal to detach it.",
            ]);

            return back()->withErrors([
                'genre' => "\"{$genre->name}\" is still used by {$dramasCount} drama(s).",
            ]);
        }

        $name = $genre->name;
        $genre->dramas()->detach();
        $genre->delete();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "Deleted genre \"{$name}\".",
        ]);

        return back();
    }
}
