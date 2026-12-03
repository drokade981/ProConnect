<?php

namespace App\Services;

use App\Models\Address;
use App\Models\Booking;
use App\Models\BookingAssignment;
use App\Models\BookingItem;
use App\Models\BookingStatusHistory;
use App\Models\Notification;
use App\Models\Payment;
use App\Models\Provider;
use App\Models\ReferralTransaction;
use App\Models\Service;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BookingDispatchService
{
    public function __construct(
        private readonly BookingPricingService $pricingService
    ) {}

    /**
     * Create a booking with upfront Online payment or COD (pending),
     * then notify and dispatch offers to all eligible verified providers.
     */
    public function createAndDispatchBooking(User $customer, array $data): Booking
    {
        return DB::transaction(function () use ($customer, $data) {
            $service = Service::active()->findOrFail((int) $data['service_id']);
            $quantity = (float) ($data['quantity'] ?? 1);

            if (! empty($data['address_id'])) {
                $address = Address::where('id', $data['address_id'])
                    ->where('user_id', $customer->id)
                    ->firstOrFail();
            } else {
                $lat = isset($data['latitude']) && $data['latitude'] !== '' ? (float) $data['latitude'] : 19.0760;
                $lng = isset($data['longitude']) && $data['longitude'] !== '' ? (float) $data['longitude'] : 72.8777;

                $address = Address::create([
                    'user_id' => $customer->id,
                    'label' => 'Booking Address',
                    'line1' => $data['address_line1'],
                    'line2' => $data['address_line2'] ?? null,
                    'landmark' => $data['landmark'] ?? null,
                    'city_id' => (int) $data['city_id'],
                    'pincode' => $data['pincode'],
                    'latitude' => $lat,
                    'longitude' => $lng,
                    'location' => DB::raw("ST_SRID(Point({$lng}, {$lat}), 4326)"),
                    'is_default' => $customer->addresses()->count() === 0,
                ]);
            }

            $lockedCustomer = User::where('id', $customer->id)->lockForUpdate()->firstOrFail();
            $requestedCredits = ! empty($data['use_credits'])
                ? (int) ($data['credits_to_redeem'] ?? Setting::getMaxCreditPerBooking())
                : 0;

            $quote = $this->pricingService->calculateQuote(
                $service->id,
                $address->city_id,
                $quantity,
                $requestedCredits,
                (int) $lockedCustomer->credit_balance
            );

            $booking = Booking::create([
                'customer_id' => $customer->id,
                'address_id' => $address->id,
                'mode' => $service->mode ?? 'at_customer',
                'status' => 'searching',
                'scheduled_start' => $data['scheduled_start'],
                'scheduled_end' => now()->parse($data['scheduled_start'])->addMinutes($quote['duration_min']),
                'subtotal' => $quote['subtotal'],
                'discount' => $quote['discount'],
                'tax' => $quote['tax'],
                'total' => $quote['total'],
                'completion_otp' => (string) random_int(1000, 9999),
                'customer_notes' => $data['customer_notes'] ?? null,
            ]);

            if ($quote['credits_applied'] > 0) {
                $lockedCustomer->decrement('credit_balance', $quote['credits_applied']);
                $shortRef = strtoupper(substr($booking->id, 0, 8));
                ReferralTransaction::create([
                    'user_id' => $lockedCustomer->id,
                    'booking_id' => $booking->id,
                    'type' => 'redeemed',
                    'points' => -$quote['credits_applied'],
                    'description' => "Redeemed {$quote['credits_applied']} credits on booking #{$shortRef}",
                ]);
            }

            BookingItem::create([
                'booking_id' => $booking->id,
                'service_id' => $service->id,
                'quantity' => $quote['quantity'],
                'unit_price' => $quote['unit_price'],
                'line_total' => $quote['subtotal'],
            ]);

            $paymentMethod = $data['payment_method']; // 'upi'|'card'|'netbanking'|'wallet'|'cash'
            $isOnline = $paymentMethod !== 'cash';

            Payment::create([
                'booking_id' => $booking->id,
                'method' => $paymentMethod,
                'status' => $isOnline ? 'captured' : 'pending',
                'amount' => $quote['total'],
                'gateway' => $isOnline ? 'hunar_online' : 'cod',
                'gateway_txn_id' => $isOnline ? 'TXN-' . strtoupper(Str::random(10)) : null,
                'idempotency_key' => 'PAY-' . $booking->id,
            ]);

            BookingStatusHistory::create([
                'booking_id' => $booking->id,
                'from_status' => 'created',
                'to_status' => 'searching',
                'changed_by' => $customer->id,
                'changed_at' => now(),
                'meta' => ['payment_method' => $paymentMethod],
            ]);

            $shortRef = strtoupper(substr($booking->id, 0, 8));
            $this->sendNotification(
                $customer->id,
                "Booking #{$shortRef} Booked",
                "Your booking for {$service->name} (₹" . number_format((float) $booking->total, 2) . ') has been placed. Notifying nearby professionals.',
                'booking_created',
                $booking->id
            );

            $this->notifyEligibleProviders($booking, $service, $address);

            return $booking->load(['items.service', 'payment', 'address.city', 'assignments']);
        });
    }

    /**
     * Find approved, active providers and send job offers + notifications.
     */
    private function notifyEligibleProviders(Booking $booking, Service $service, Address $address): void
    {
        $providers = Provider::approved()
            ->whereHas('user', fn ($q) => $q->where('status', 'active'))
            ->whereHas('services', fn ($q) => $q->where('service_id', $service->id)->where('is_enabled', true))
            ->get();

        // Fallback to any approved active providers in the marketplace if none explicitly mapped to this service
        if ($providers->isEmpty()) {
            $providers = Provider::approved()
                ->whereHas('user', fn ($q) => $q->where('status', 'active'))
                ->get();
        }

        $shortRef = strtoupper(substr($booking->id, 0, 8));
        $cityName = $address->city?->name ?? 'your city';

        foreach ($providers as $provider) {
            $assignment = BookingAssignment::create([
                'booking_id' => $booking->id,
                'provider_id' => $provider->user_id,
                'status' => 'offered',
                'distance_km' => 3.50,
                'offered_at' => now(),
                'expires_at' => now()->addMinutes(15),
            ]);

            Notification::create([
                'user_id' => $provider->user_id,
                'channel' => 'push',
                'title' => "New Request #{$shortRef}: {$service->name}",
                'body' => "Location: {$cityName} ({$address->pincode}) · Total: ₹" . number_format((float) $booking->total, 2),
                'data' => [
                    'type' => 'booking_offer',
                    'booking_id' => $booking->id,
                    'assignment_id' => $assignment->id,
                ],
                'sent_at' => now(),
            ]);
        }
    }

    /**
     * One provider accepts the request; all other offered requests for this booking are cancelled automatically.
     */
    public function acceptAssignment(Provider $provider, string $assignmentId): Booking
    {
        return DB::transaction(function () use ($provider, $assignmentId) {
            $assignment = BookingAssignment::where('id', $assignmentId)
                ->where('provider_id', $provider->user_id)
                ->lockForUpdate()
                ->firstOrFail();

            $booking = Booking::where('id', $assignment->booking_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($booking->status !== 'searching' || $assignment->status !== 'offered') {
                throw ValidationException::withMessages([
                    'assignment' => ['This request has already been accepted by another professional or is no longer available.'],
                ]);
            }

            // 1. Accept this provider's assignment
            $assignment->update([
                'status' => 'accepted',
                'responded_at' => now(),
            ]);

            // 2. Automatically cancel all other offered assignments for this booking
            $otherOffers = BookingAssignment::where('booking_id', $booking->id)
                ->where('id', '!=', $assignment->id)
                ->where('status', 'offered')
                ->get();

            if ($otherOffers->isNotEmpty()) {
                BookingAssignment::whereIn('id', $otherOffers->pluck('id'))
                    ->update([
                        'status' => 'cancelled',
                        'responded_at' => now(),
                    ]);

                $shortRef = strtoupper(substr($booking->id, 0, 8));
                foreach ($otherOffers as $other) {
                    Notification::create([
                        'user_id' => $other->provider_id,
                        'channel' => 'push',
                        'title' => "Request #{$shortRef} Closed",
                        'body' => 'Another Hunar professional accepted this booking, so your offer has been automatically cancelled.',
                        'data' => [
                            'type' => 'booking_offer_cancelled',
                            'booking_id' => $booking->id,
                        ],
                        'sent_at' => now(),
                    ]);
                }
            }

            // 3. Assign provider on the booking
            $booking->update([
                'provider_id' => $provider->user_id,
                'status' => 'accepted',
            ]);

            BookingStatusHistory::create([
                'booking_id' => $booking->id,
                'from_status' => 'searching',
                'to_status' => 'accepted',
                'changed_by' => $provider->user_id,
                'changed_at' => now(),
            ]);

            $shortRef = strtoupper(substr($booking->id, 0, 8));
            $this->sendNotification(
                $booking->customer_id,
                "Booking #{$shortRef} Accepted!",
                "{$provider->display_name} has accepted your request and will arrive at the scheduled slot.",
                'booking_accepted',
                $booking->id
            );
            $this->sendNotification(
                $provider->user_id,
                "Request #{$shortRef} Accepted",
                'You accepted this booking. Tap to view customer address and start the job.',
                'booking_accepted',
                $booking->id
            );

            return $booking->fresh(['provider', 'payment', 'assignments']);
        });
    }

    public function rejectAssignment(Provider $provider, string $assignmentId): void
    {
        $assignment = BookingAssignment::where('id', $assignmentId)
            ->where('provider_id', $provider->user_id)
            ->where('status', 'offered')
            ->firstOrFail();

        $assignment->update([
            'status' => 'rejected',
            'responded_at' => now(),
        ]);
    }

    public function startService(Provider $provider, string $bookingId): Booking
    {
        $booking = Booking::where('id', $bookingId)
            ->where('provider_id', $provider->user_id)
            ->firstOrFail();

        if ($booking->status !== 'accepted') {
            throw ValidationException::withMessages([
                'status' => ['Only accepted bookings can be started.'],
            ]);
        }

        $booking->update([
            'status' => 'in_progress',
            'actual_start' => now(),
        ]);

        BookingStatusHistory::create([
            'booking_id' => $booking->id,
            'from_status' => 'accepted',
            'to_status' => 'in_progress',
            'changed_by' => $provider->user_id,
            'changed_at' => now(),
        ]);

        $shortRef = strtoupper(substr($booking->id, 0, 8));
        $this->sendNotification(
            $booking->customer_id,
            "Service #{$shortRef} Started",
            "{$provider->display_name} has started your service. Keep your 4-digit OTP ({$booking->completion_otp}) ready for completion.",
            'booking_started',
            $booking->id
        );
        $this->sendNotification(
            $provider->user_id,
            "Service #{$shortRef} Started",
            'Job is now in progress. Enter the customer OTP when finished.',
            'booking_started',
            $booking->id
        );

        return $booking;
    }

    /**
     * Complete the service after OTP verification; captures COD payment if method is cash.
     */
    public function completeService(Provider $provider, string $bookingId, string $otp, bool $codCollected = true): Booking
    {
        return DB::transaction(function () use ($provider, $bookingId, $otp, $codCollected) {
            $booking = Booking::with('payment')
                ->where('id', $bookingId)
                ->where('provider_id', $provider->user_id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! in_array($booking->status, ['accepted', 'in_progress'], true)) {
                throw ValidationException::withMessages([
                    'status' => ['Only accepted or in-progress bookings can be completed.'],
                ]);
            }

            if ((string) $booking->completion_otp !== trim($otp)) {
                throw ValidationException::withMessages([
                    'completion_otp' => ['Invalid completion OTP. Please ask the customer for their 4-digit OTP.'],
                ]);
            }

            $fromStatus = $booking->status;
            $booking->update([
                'status' => 'completed',
                'actual_end' => now(),
            ]);

            $provider->increment('jobs_completed');

            if ($booking->payment && $booking->payment->method === 'cash' && $booking->payment->status === 'pending') {
                if (! $codCollected) {
                    throw ValidationException::withMessages([
                        'cod_collected' => ['Please confirm COD cash collection after completing the service.'],
                    ]);
                }

                $booking->payment->update([
                    'status' => 'captured',
                    'gateway_txn_id' => 'COD-' . strtoupper(Str::random(8)),
                ]);
            }

            BookingStatusHistory::create([
                'booking_id' => $booking->id,
                'from_status' => $fromStatus,
                'to_status' => 'completed',
                'changed_by' => $provider->user_id,
                'changed_at' => now(),
            ]);

            $shortRef = strtoupper(substr($booking->id, 0, 8));
            $this->sendNotification(
                $booking->customer_id,
                "Service #{$shortRef} Completed",
                'Your Hunar service is complete. Thank you for booking with us!',
                'booking_completed',
                $booking->id
            );
            $providerPayMsg = ($booking->payment && $booking->payment->method === 'cash')
                ? 'Service completed and COD ₹' . number_format((float) $booking->total, 2) . ' collected.'
                : 'Service completed. Online payment ₹' . number_format((float) $booking->total, 2) . ' settled.';
            $this->sendNotification(
                $provider->user_id,
                "Service #{$shortRef} Completed",
                $providerPayMsg,
                'booking_completed',
                $booking->id
            );

            return $booking->fresh(['payment', 'provider']);
        });
    }

    /**
     * Allow the customer to cancel a booking if no provider has accepted yet
     * or if a provider accepted but has not started the service yet.
     */
    public function cancelBookingByCustomer(User $customer, string $bookingId): Booking
    {
        return DB::transaction(function () use ($customer, $bookingId) {
            $booking = Booking::with(['payment', 'assignments', 'items.service'])
                ->where('id', $bookingId)
                ->lockForUpdate()
                ->firstOrFail();

            if ($booking->customer_id !== $customer->id) {
                abort(403, 'You are not authorized to cancel this booking.');
            }

            if (! in_array($booking->status, ['created', 'searching', 'assigned', 'accepted'], true)) {
                throw ValidationException::withMessages([
                    'booking' => 'This booking cannot be cancelled because the service has already started, completed, or been cancelled.',
                ]);
            }

            $fromStatus = $booking->status;
            $booking->update(['status' => 'cancelled']);

            BookingStatusHistory::create([
                'booking_id' => $booking->id,
                'from_status' => $fromStatus,
                'to_status' => 'cancelled',
                'changed_by' => $customer->id,
                'note' => 'Cancelled by customer before service start',
            ]);

            BookingAssignment::where('booking_id', $booking->id)
                ->whereIn('status', ['offered', 'accepted'])
                ->update([
                    'status' => 'cancelled',
                    'responded_at' => now(),
                ]);

            if ($booking->payment) {
                if ($booking->payment->status === 'captured') {
                    $booking->payment->update(['status' => 'refunded']);
                } elseif (in_array($booking->payment->status, ['pending', 'authorized'], true)) {
                    $booking->payment->update(['status' => 'failed']);
                }
            }

            $shortRef = strtoupper(substr($booking->id, 0, 8));
            $redeemedPoints = abs((int) ReferralTransaction::where('booking_id', $booking->id)
                ->where('user_id', $customer->id)
                ->where('type', 'redeemed')
                ->sum('points'));

            if ($redeemedPoints > 0) {
                $lockedCustomer = User::where('id', $customer->id)->lockForUpdate()->first();
                if ($lockedCustomer) {
                    $lockedCustomer->increment('credit_balance', $redeemedPoints);
                    ReferralTransaction::create([
                        'user_id' => $lockedCustomer->id,
                        'booking_id' => $booking->id,
                        'type' => 'earned',
                        'points' => $redeemedPoints,
                        'description' => "Refunded {$redeemedPoints} credits for cancelled booking #{$shortRef}",
                    ]);
                }
            }

            $this->sendNotification(
                $customer->id,
                "Booking #{$shortRef} Cancelled",
                $booking->payment && $booking->payment->status === 'refunded'
                    ? 'Your booking has been cancelled and your online payment has been refunded.'
                    : 'Your booking has been cancelled.',
                'booking_cancelled',
                $booking->id
            );

            if ($booking->provider_id) {
                $this->sendNotification(
                    $booking->provider_id,
                    "Booking #{$shortRef} Cancelled by Customer",
                    'The customer cancelled this booking before the service started.',
                    'booking_cancelled',
                    $booking->id
                );
            }

            return $booking->fresh(['payment', 'provider', 'assignments']);
        });
    }

    private function sendNotification(
        string $userId,
        string $title,
        string $body,
        string $type,
        string $bookingId,
        array $extra = []
    ): Notification {
        return Notification::create([
            'user_id' => $userId,
            'channel' => 'push',
            'title' => $title,
            'body' => $body,
            'data' => array_merge([
                'type' => $type,
                'booking_id' => $bookingId,
            ], $extra),
            'sent_at' => now(),
        ]);
    }
}
