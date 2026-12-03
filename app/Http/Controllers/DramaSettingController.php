<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreDramaSettingRequest;
use App\Http\Requests\UpdateDramaSettingRequest;
use App\Models\Drama;
use App\Models\DramaSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;

class DramaSettingController extends Controller
{
    public function store(StoreDramaSettingRequest $request): RedirectResponse
    {
        $name = $request->validated('name');

        $setting = DramaSetting::create([
            'name' => $name,
            'slug' => Str::slug($name),
        ]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "Added setting \"{$setting->name}\" ♡",
        ]);

        return back();
    }

    public function update(UpdateDramaSettingRequest $request, DramaSetting $dramaSetting): RedirectResponse
    {
        $oldName = $dramaSetting->name;
        $newName = $request->validated('name');

        $dramaSetting->update([
            'name' => $newName,
            'slug' => Str::slug($newName),
        ]);

        Drama::query()
            ->whereRaw("LOWER(COALESCE(setting, '')) = ?", [Str::lower($oldName)])
            ->update(['setting' => $newName]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "Updated setting to \"{$dramaSetting->name}\".",
        ]);

        return back();
    }

    public function destroy(Request $request, DramaSetting $dramaSetting): RedirectResponse
    {
        $dramasCount = Drama::query()
            ->whereRaw("LOWER(COALESCE(setting, '')) = ?", [Str::lower($dramaSetting->name)])
            ->count();

        if ($dramasCount > 0 && ! $request->boolean('force')) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => "\"{$dramaSetting->name}\" is still used by {$dramasCount} drama(s). Confirm removal to clear it from those dramas.",
            ]);

            return back()->withErrors([
                'setting' => "\"{$dramaSetting->name}\" is still used by {$dramasCount} drama(s).",
            ]);
        }

        $name = $dramaSetting->name;
        Drama::query()
            ->whereRaw("LOWER(COALESCE(setting, '')) = ?", [Str::lower($name)])
            ->update(['setting' => null]);

        $dramaSetting->delete();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "Deleted setting \"{$name}\".",
        ]);

        return back();
    }
}
