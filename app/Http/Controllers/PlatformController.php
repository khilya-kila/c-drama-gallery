<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePlatformRequest;
use App\Http\Requests\UpdatePlatformRequest;
use App\Models\Drama;
use App\Models\Platform;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;

class PlatformController extends Controller
{
    public function store(StorePlatformRequest $request): RedirectResponse
    {
        $name = $request->validated('name');

        $platform = Platform::create([
            'name' => $name,
            'slug' => self::makeSlug($name),
        ]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "Added platform \"{$platform->name}\" ♡",
        ]);

        return back();
    }

    public function update(UpdatePlatformRequest $request, Platform $platform): RedirectResponse
    {
        $oldName = $platform->name;
        $newName = $request->validated('name');

        $platform->update([
            'name' => $newName,
            'slug' => self::makeSlug($newName),
        ]);

        Drama::query()
            ->whereRaw("LOWER(COALESCE(platform, '')) = ?", [Str::lower($oldName)])
            ->update(['platform' => $newName]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "Updated platform to \"{$platform->name}\".",
        ]);

        return back();
    }

    public function destroy(Request $request, Platform $platform): RedirectResponse
    {
        $dramasCount = Drama::query()
            ->whereRaw("LOWER(COALESCE(platform, '')) = ?", [Str::lower($platform->name)])
            ->count();

        if ($dramasCount > 0 && ! $request->boolean('force')) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => "\"{$platform->name}\" is still used by {$dramasCount} drama(s). Confirm removal to clear it from those dramas.",
            ]);

            return back()->withErrors([
                'platform' => "\"{$platform->name}\" is still used by {$dramasCount} drama(s).",
            ]);
        }

        $name = $platform->name;
        Drama::query()
            ->whereRaw("LOWER(COALESCE(platform, '')) = ?", [Str::lower($name)])
            ->update(['platform' => null]);

        $platform->delete();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "Deleted platform \"{$name}\".",
        ]);

        return back();
    }

    private static function makeSlug(string $name): string
    {
        $slug = Str::slug($name);

        return $slug !== '' ? $slug : 'platform-'.substr(md5(Str::lower($name)), 0, 8);
    }
}
