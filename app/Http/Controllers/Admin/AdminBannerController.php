<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Banner;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminBannerController extends Controller
{
    public function index(): View
    {
        $banners = Banner::orderBy('sort_order')->orderByDesc('id')->get();
        return view('admin.banners.index', compact('banners'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'tag' => 'required|string|max:60',
            'title' => 'required|string|max:160',
            'description' => 'nullable|string|max:500',
            'cta_text' => 'required|string|max:60',
            'target_url' => 'required|string|max:255',
            'bg_gradient' => 'required|string|max:255',
            'sort_order' => 'nullable|integer',
        ]);

        Banner::create([
            'tag' => $validated['tag'],
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'cta_text' => $validated['cta_text'],
            'target_url' => $validated['target_url'],
            'bg_gradient' => $validated['bg_gradient'],
            'sort_order' => $validated['sort_order'] ?? 0,
            'is_active' => true,
        ]);

        return back()->with('success', 'Spotlight banner created successfully.');
    }

    public function toggle(int $id): RedirectResponse
    {
        $banner = Banner::findOrFail($id);
        $banner->update(['is_active' => ! $banner->is_active]);

        $state = $banner->is_active ? 'activated' : 'deactivated';
        return back()->with('success', "Banner \"{$banner->title}\" has been {$state}.");
    }

    public function destroy(int $id): RedirectResponse
    {
        $banner = Banner::findOrFail($id);
        $banner->delete();

        return back()->with('success', 'Banner deleted successfully.');
    }
}

