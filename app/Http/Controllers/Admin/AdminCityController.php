<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\City;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminCityController extends Controller
{
    public function index(): View
    {
        $cities = City::orderBy('name')->get();
        return view('admin.cities.index', compact('cities'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:120|unique:cities,name',
            'state' => 'required|string|max:120',
            'eta_mins' => 'required|integer|min:10|max:180',
            'sample_area' => 'nullable|string|max:255',
        ]);

        City::create([
            'name' => $validated['name'],
            'state' => $validated['state'],
            'country' => 'IN',
            'timezone' => 'Asia/Kolkata',
            'eta_mins' => $validated['eta_mins'],
            'sample_area' => $validated['sample_area'] ?? null,
            'is_active' => true,
        ]);

        return back()->with('success', "City {$validated['name']} added successfully.");
    }

    public function toggle(int $id): RedirectResponse
    {
        $city = City::findOrFail($id);
        $city->update(['is_active' => ! $city->is_active]);

        $state = $city->is_active ? 'activated' : 'deactivated';
        return back()->with('success', "City {$city->name} has been {$state}.");
    }
}

