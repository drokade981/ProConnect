<?php

namespace App\Services;

use App\Models\CityServicePrice;
use App\Models\Service;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

class ServiceCacheService
{
    public const CACHE_TTL_SECONDS = 21600; // 6 hours

    public function cacheKey(int $serviceId): string
    {
        return "service_data:{$serviceId}";
    }

    /**
     * Fetch service details and city-specific prices from Redis,
     * falling back to the database on cache miss or Redis outage.
     */
    public function getServiceData(int $serviceId): array
    {
        $key = $this->cacheKey($serviceId);

        try {
            return Cache::store('redis')->remember(
                $key,
                self::CACHE_TTL_SECONDS,
                fn () => $this->loadFromDatabase($serviceId)
            );
        } catch (Throwable $e) {
            Log::warning('Redis service cache unavailable, falling back to DB.', [
                'service_id' => $serviceId,
                'error' => $e->getMessage(),
            ]);

            return $this->loadFromDatabase($serviceId);
        }
    }

    /**
     * Invalidate cached service data in Redis when service or price changes.
     */
    public function forget(int $serviceId): void
    {
        try {
            Cache::store('redis')->forget($this->cacheKey($serviceId));
        } catch (Throwable $e) {
            Log::warning('Failed to forget Redis service cache.', [
                'service_id' => $serviceId,
                'error' => $e->getMessage(),
            ]);
        }
    }

    private function loadFromDatabase(int $serviceId): array
    {
        $service = Service::with('category')->findOrFail($serviceId);

        $cityPrices = CityServicePrice::where('service_id', $service->id)
            ->pluck('base_price', 'city_id')
            ->map(fn ($price) => (float) $price)
            ->all();

        return [
            'id' => $service->id,
            'name' => $service->name,
            'category_name' => $service->category?->name ?? 'Service',
            'pricing_model' => $service->pricing_model,
            'mode' => $service->mode,
            'duration_min' => $service->duration_min ?? 45,
            'base_price' => (float) ($service->base_price ?? 499.00),
            'city_prices' => $cityPrices,
        ];
    }
}
