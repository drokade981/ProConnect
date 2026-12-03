<?php

namespace App\Services;

use App\Models\CityServicePrice;
use App\Models\Service;

class BookingPricingService
{
    public const GST_RATE = 0.18;

    public function calculateQuote(int $serviceId, ?int $cityId = null, float $quantity = 1): array
    {
        $service = Service::with('category')->findOrFail($serviceId);

        $unitPrice = (float) ($service->base_price ?? 499.00);

        if ($cityId) {
            $cityPrice = CityServicePrice::where('service_id', $service->id)
                ->where('city_id', $cityId)
                ->first();

            if ($cityPrice) {
                $unitPrice = (float) $cityPrice->base_price;
            }
        }

        $qty = max(1, $quantity);
        $subtotal = round($unitPrice * $qty, 2);
        $tax = round($subtotal * self::GST_RATE, 2);
        $discount = 0.00;
        $total = round($subtotal + $tax - $discount, 2);

        return [
            'service_id' => $service->id,
            'service_name' => $service->name,
            'category_name' => $service->category?->name ?? 'Service',
            'pricing_model' => $service->pricing_model,
            'mode' => $service->mode,
            'duration_min' => $service->duration_min ?? 45,
            'quantity' => $qty,
            'unit_price' => $unitPrice,
            'subtotal' => $subtotal,
            'tax_rate_pct' => (int) (self::GST_RATE * 100),
            'tax' => $tax,
            'discount' => $discount,
            'total' => $total,
        ];
    }
}
