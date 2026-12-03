<?php

namespace App\Services;

use App\Models\Setting;

class BookingPricingService
{
    public const GST_RATE = 0.18;

    public function __construct(
        private readonly ServiceCacheService $serviceCache
    ) {}

    public function calculateQuote(
        int $serviceId,
        ?int $cityId = null,
        float $quantity = 1,
        int $requestedCredits = 0,
        int $userBalance = 0
    ): array {
        $service = $this->serviceCache->getServiceData($serviceId);

        $unitPrice = (float) ($service['base_price'] ?? 499.00);

        if ($cityId && isset($service['city_prices'][$cityId])) {
            $unitPrice = (float) $service['city_prices'][$cityId];
        }

        $qty = max(1, $quantity);
        $subtotal = round($unitPrice * $qty, 2);
        $tax = round($subtotal * self::GST_RATE, 2);
        $grossTotal = round($subtotal + $tax, 2);

        $maxPerBooking = Setting::getMaxCreditPerBooking();
        $appliedCredits = min(
            max(0, $requestedCredits),
            $maxPerBooking,
            max(0, $userBalance),
            (int) floor($grossTotal)
        );

        $discount = (float) $appliedCredits;
        $total = max(0.00, round($grossTotal - $discount, 2));

        return [
            'service_id' => $service['id'],
            'service_name' => $service['name'],
            'category_name' => $service['category_name'] ?? 'Service',
            'pricing_model' => $service['pricing_model'],
            'mode' => $service['mode'],
            'duration_min' => $service['duration_min'] ?? 45,
            'quantity' => $qty,
            'unit_price' => $unitPrice,
            'subtotal' => $subtotal,
            'tax_rate_pct' => (int) (self::GST_RATE * 100),
            'tax' => $tax,
            'discount' => $discount,
            'credits_applied' => $appliedCredits,
            'max_credit_per_booking' => $maxPerBooking,
            'available_credits' => max(0, $userBalance),
            'total' => $total,
        ];
    }
}
