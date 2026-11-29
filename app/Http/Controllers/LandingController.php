<?php

namespace App\Http\Controllers;

use App\Models\Banner;
use App\Models\Category;
use App\Models\City;
use App\Models\Service;
use Illuminate\View\View;

class LandingController extends Controller
{
    public function index(): View
    {
        $cities = City::where('is_active', true)
            ->orderBy('id')
            ->get()
            ->mapWithKeys(fn (City $city) => [
                $city->name => [
                    'id' => $city->id,
                    'eta' => $city->eta_mins ?? 40,
                    'sampleArea' => $city->sample_area ?: "{$city->name}, {$city->state}",
                ],
            ]);

        $categories = Category::where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        $categoryTiles = $categories->map(fn (Category $cat) => [
            'id' => $cat->slug,
            'name' => $cat->name,
            'arrival' => $cat->avg_arrival_mins ?? 35,
            'bg' => $cat->tile_bg ?: 'linear-gradient(135deg, rgba(31,42,107,0.14), rgba(255,159,28,0.14))',
            'iconBg' => $cat->icon_bg ?: '#1F2A6B',
            'icon' => $cat->icon_key ?: 'sparkles',
            'targetRow' => $cat->show_in_rows ? "row-{$cat->slug}" : 'most-booked',
        ])->values();

        $categoryRows = $categories->where('show_in_rows', true)
            ->map(fn (Category $cat) => [
                'id' => "row-{$cat->slug}",
                'key' => $cat->slug,
                'title' => $cat->name,
                'subtitle' => $cat->row_subtitle ?: "Verified {$cat->name} professionals at your doorstep",
            ])->values();

        $services = Service::with(['category', 'cityPrices.city'])
            ->where('is_active', true)
            ->whereHas('category', fn ($q) => $q->where('is_active', true))
            ->get()
            ->map(function (Service $svc) {
                $cityPrices = [];
                foreach ($svc->cityPrices as $cp) {
                    if ($cp->city) {
                        $cityPrices[$cp->city->name] = (float) $cp->base_price;
                    }
                }

                $fallbackPrice = (float) ($svc->base_price ?? 499);
                if ($fallbackPrice <= 0 && ! empty($cityPrices)) {
                    $fallbackPrice = (float) reset($cityPrices);
                }

                return [
                    'id' => 'svc-' . $svc->id,
                    'name' => $svc->name,
                    'category' => $svc->category?->slug ?? 'general',
                    'mostBooked' => (bool) $svc->is_most_booked,
                    'rating' => (float) ($svc->rating ?? 4.8),
                    'reviews' => $svc->reviews_label ?: '1.2k',
                    'duration' => ($svc->duration_min ?? 45) . ' mins',
                    'price' => $fallbackPrice,
                    'cityPrices' => $cityPrices,
                    'gradient' => $svc->card_gradient ?: 'linear-gradient(135deg, #1F2A6B, #7C5CFF)',
                    'icon' => $svc->icon_key ?: ($svc->category?->icon_key ?? 'sparkles'),
                ];
            })->values();

        $banners = Banner::where('is_active', true)
            ->orderBy('sort_order')
            ->get()
            ->map(fn (Banner $banner) => [
                'tag' => $banner->tag,
                'title' => $banner->title,
                'desc' => $banner->description ?? '',
                'cta' => $banner->cta_text,
                'target' => $banner->target_url ?: '#most-booked',
                'bg' => $banner->bg_gradient ?: 'linear-gradient(135deg, #1F2A6B 0%, #7C5CFF 100%)',
            ])->values();

        $defaultCity = $cities->has('Bengaluru')
            ? 'Bengaluru'
            : ($cities->keys()->first() ?? 'Bengaluru');

        $hunarData = [
            'defaultCity' => $defaultCity,
            'cities' => $cities,
            'categories' => $categoryTiles,
            'categoryRows' => $categoryRows,
            'services' => $services,
            'banners' => $banners,
        ];

        return view('welcome', compact('hunarData'));
    }
}

