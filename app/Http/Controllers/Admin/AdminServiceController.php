<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\City;
use App\Models\CityServicePrice;
use App\Models\Service;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AdminServiceController extends Controller
{
    /**
     * Display service catalog & category manager.
     */
    public function index(): View
    {
        $categories = Category::with(['services.cityPrices.city'])->orderBy('sort_order')->get();
        $cities = City::where('is_active', true)->get();

        return view('admin.services.index', compact('categories', 'cities'));
    }

    /**
     * Store a new service category.
     */
    public function storeCategory(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'parent_id' => 'nullable|exists:categories,id',
            'icon_url' => 'nullable|url',
            'avg_arrival_mins' => 'nullable|integer|min:10|max:180',
            'icon_key' => 'nullable|string|max:50',
            'row_subtitle' => 'nullable|string|max:255',
            'show_in_rows' => 'nullable|boolean',
            'requires_license' => 'nullable|boolean',
            'sort_order' => 'nullable|integer',
        ]);

        Category::create([
            'name' => $validated['name'],
            'slug' => Str::slug($validated['name']).'-'.time(),
            'parent_id' => $validated['parent_id'] ?? null,
            'icon_url' => $validated['icon_url'] ?? null,
            'avg_arrival_mins' => $validated['avg_arrival_mins'] ?? 35,
            'icon_key' => $validated['icon_key'] ?? 'sparkles',
            'row_subtitle' => $validated['row_subtitle'] ?? null,
            'show_in_rows' => $request->boolean('show_in_rows'),
            'requires_license' => $request->boolean('requires_license'),
            'sort_order' => $validated['sort_order'] ?? 0,
            'is_active' => true,
        ]);

        return back()->with('success', 'New service category created successfully.');
    }

    /**
     * Toggle active status of a category.
     */
    public function toggleCategory(int $id): RedirectResponse
    {
        $category = Category::findOrFail($id);
        $category->update(['is_active' => ! $category->is_active]);

        $status = $category->is_active ? 'activated' : 'deactivated';
        return back()->with('success', "Category {$category->name} has been {$status}.");
    }

    /**
     * Store a new service with initial base pricing.
     */
    public function storeService(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'category_id' => 'required|exists:categories,id',
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'pricing_model' => 'required|in:fixed,hourly,per_unit,quote',
            'mode' => 'required|in:at_customer,at_provider,online',
            'duration_min' => 'nullable|integer|min:5',
            'base_price' => 'nullable|numeric|min:0',
            'city_id' => 'nullable|exists:cities,id',
            'is_most_booked' => 'nullable|boolean',
        ]);

        $service = Service::create([
            'category_id' => $validated['category_id'],
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'pricing_model' => $validated['pricing_model'],
            'mode' => $validated['mode'],
            'duration_min' => $validated['duration_min'] ?? 45,
            'base_price' => $validated['base_price'] ?? 499.00,
            'is_most_booked' => $request->boolean('is_most_booked'),
            'is_active' => true,
        ]);

        if (! empty($validated['base_price']) && ! empty($validated['city_id'])) {
            CityServicePrice::create([
                'service_id' => $service->id,
                'city_id' => $validated['city_id'],
                'base_price' => $validated['base_price'],
                'unit_label' => $service->pricing_model === 'hourly' ? 'hour' : 'visit',
                'platform_commission_pct' => 20.00,
            ]);
        }

        return back()->with('success', 'Service added to marketplace catalog successfully.');
    }

    /**
     * Toggle active status of a service.
     */
    public function toggleService(Request $request, int $id): RedirectResponse|JsonResponse
    {
        $service = Service::with('category')->findOrFail($id);

        // Prevent activating a service if its parent category is inactive
        if (! $service->is_active && $service->category && ! $service->category->is_active) {
            $errorMsg = "Category \"{$service->category->name}\" is inactive. Activate the category before enabling \"{$service->name}\".";

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'category_inactive' => true,
                    'is_active' => (bool) $service->is_active,
                    'message' => $errorMsg,
                ], 422);
            }

            return back()->with('error', $errorMsg);
        }

        $service->update(['is_active' => ! $service->is_active]);
        app(\App\Services\ServiceCacheService::class)->forget($service->id);

        $status = $service->is_active ? 'activated' : 'deactivated';
        $message = "Service {$service->name} has been {$status}.";

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'is_active' => (bool) $service->is_active,
                'category_inactive' => $service->category ? ! $service->category->is_active : false,
                'message' => $message,
            ]);
        }

        return back()->with('success', $message);
    }

    /**
     * Update the base price (and optional city-specific price) of a service.
     */
    public function updatePrice(Request $request, int $id): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'base_price' => 'required|numeric|min:0|max:999999',
            'city_id' => 'nullable|exists:cities,id',
        ]);

        $service = Service::findOrFail($id);
        $newPrice = round((float) $validated['base_price'], 2);

        if (! empty($validated['city_id'])) {
            CityServicePrice::updateOrCreate(
                ['service_id' => $service->id, 'city_id' => $validated['city_id']],
                [
                    'base_price' => $newPrice,
                    'unit_label' => $service->pricing_model === 'hourly' ? 'hour' : 'visit',
                    'platform_commission_pct' => 20.00,
                ]
            );
        } else {
            $service->update(['base_price' => $newPrice]);
        }

        app(\App\Services\ServiceCacheService::class)->forget($service->id);

        $message = "Price for {$service->name} updated to ₹" . number_format($newPrice, 2) . '.';

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'base_price' => number_format($newPrice, 2, '.', ''),
                'message' => $message,
            ]);
        }

        return back()->with('success', $message);
    }
}

