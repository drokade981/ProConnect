<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Category;
use App\Models\City;
use App\Models\Notification;
use App\Models\Service;
use App\Services\BookingDispatchService;
use App\Services\BookingPricingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class CustomerBookingController extends Controller
{
    public function index(Request $request, BookingPricingService $pricingService): View|RedirectResponse
    {
        if (Auth::user()?->role === 'provider') {
            return redirect()->route('provider.requests')->with('error', 'Service providers cannot book services.');
        }

        $search = trim((string) $request->query('q', ''));
        $categoryId = $request->query('category_id');
        $selectedCityId = $request->query('city_id');
        $selectedServiceId = $request->query('service_id');

        $servicesQuery = Service::with(['category', 'cityPrices'])
            ->active()
            ->whereHas('category', fn ($q) => $q->active());

        if ($search !== '') {
            $servicesQuery->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhereHas('category', fn ($cq) => $cq->where('name', 'like', "%{$search}%"));
            });
        }

        if ($categoryId) {
            $servicesQuery->where('category_id', (int) $categoryId);
        }

        $services = $servicesQuery->orderByDesc('is_most_booked')->orderBy('name')->get();
        $categories = Category::active()->orderBy('sort_order')->get();
        $cities = City::active()->orderBy('name')->get();

        $user = Auth::user();
        $addresses = $user ? $user->addresses()->with('city')->get() : collect();

        $selectedService = $selectedServiceId
            ? $services->firstWhere('id', (int) $selectedServiceId) ?? Service::active()->find((int) $selectedServiceId)
            : $services->first();

        $cityIdForQuote = $selectedCityId
            ? (int) $selectedCityId
            : ($addresses->first()?->city_id ?? $cities->first()?->id);

        $initialQuote = $selectedService
            ? $pricingService->calculateQuote($selectedService->id, $cityIdForQuote, 1, 0, (int) ($user?->credit_balance ?? 0))
            : null;

        return view('bookings.create', compact(
            'services',
            'categories',
            'cities',
            'addresses',
            'selectedService',
            'cityIdForQuote',
            'initialQuote',
            'search',
            'categoryId'
        ));
    }

    public function quote(Request $request, BookingPricingService $pricingService): JsonResponse
    {
        $validated = $request->validate([
            'service_id' => ['required', 'integer', 'min:1'],
            'city_id' => ['nullable', 'integer', 'min:1'],
            'quantity' => ['nullable', 'numeric', 'min:1', 'max:20'],
            'use_credits' => ['nullable', 'boolean'],
            'credits_to_redeem' => ['nullable', 'integer', 'min:0'],
        ]);

        $userBalance = (int) (Auth::user()?->credit_balance ?? 0);
        $requestedCredits = ! empty($validated['use_credits'])
            ? (int) ($validated['credits_to_redeem'] ?? \App\Models\Setting::getMaxCreditPerBooking())
            : 0;

        $quote = $pricingService->calculateQuote(
            (int) $validated['service_id'],
            isset($validated['city_id']) ? (int) $validated['city_id'] : null,
            (float) ($validated['quantity'] ?? 1),
            $requestedCredits,
            $userBalance
        );

        return response()->json([
            'success' => true,
            'quote' => $quote,
        ]);
    }

    public function store(Request $request, BookingDispatchService $dispatchService): JsonResponse|RedirectResponse
    {
        if (Auth::user()?->role === 'provider') {
            abort(403, 'Service providers cannot book services.');
        }

        $validated = $request->validate([
            'service_id' => ['required', 'exists:services,id'],
            'quantity' => ['nullable', 'numeric', 'min:1', 'max:20'],
            'scheduled_start' => ['required', 'date', 'after_or_equal:now'],
            'payment_method' => ['required', 'in:upi,card,netbanking,wallet,cash'],
            'address_id' => ['nullable', 'exists:addresses,id'],
            'city_id' => ['required_without:address_id', 'nullable', 'exists:cities,id'],
            'pincode' => ['required_without:address_id', 'nullable', 'digits:6'],
            'address_line1' => ['required_without:address_id', 'nullable', 'string', 'max:255'],
            'address_line2' => ['nullable', 'string', 'max:255'],
            'landmark' => ['nullable', 'string', 'max:255'],
            'customer_notes' => ['nullable', 'string', 'max:500'],
            'use_credits' => ['nullable', 'boolean'],
            'credits_to_redeem' => ['nullable', 'integer', 'min:0'],
        ]);

        $booking = $dispatchService->createAndDispatchBooking(Auth::user(), $validated);
        $shortRef = strtoupper(substr($booking->id, 0, 8));
        $notifiedCount = $booking->assignments->count();

        $msg = "Booking #{$shortRef} placed! Notified {$notifiedCount} verified professional(s).";

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => $msg,
                'booking_id' => $booking->id,
                'redirect' => route('bookings.my'),
            ], 201);
        }

        return redirect()->route('bookings.my')->with('success', $msg);
    }

    public function myBookings(): View|RedirectResponse
    {
        if (Auth::user()?->role === 'provider') {
            return redirect()->route('provider.requests');
        }

        $bookings = Booking::with(['items.service', 'provider.user', 'payment', 'address.city', 'statusHistory'])
            ->where('customer_id', Auth::id())
            ->latest()
            ->get();

        return view('bookings.index', compact('bookings'));
    }

    public function show(string $id): View
    {
        $booking = Booking::with([
            'items.service',
            'customer',
            'provider.user',
            'payment',
            'address.city',
            'statusHistory.changedByUser',
            'assignments',
        ])->findOrFail($id);

        $user = Auth::user();
        $isCustomer = $booking->customer_id === $user->id;
        $isAssignedProvider = $booking->provider_id === $user->id;
        $hasAssignment = $booking->assignments->contains('provider_id', $user->id);
        $isStaff = in_array($user->role, ['admin', 'support'], true);

        abort_unless($isCustomer || $isAssignedProvider || $hasAssignment || $isStaff, 403);

        $providerOffer = $booking->assignments
            ->where('provider_id', $user->id)
            ->where('status', 'offered')
            ->first();

        return view('bookings.show', compact('booking', 'isCustomer', 'isAssignedProvider', 'providerOffer'));
    }

    public function cancel(Request $request, string $booking, BookingDispatchService $dispatchService): JsonResponse|RedirectResponse
    {
        $cancelled = $dispatchService->cancelBookingByCustomer(Auth::user(), $booking);
        $shortRef = strtoupper(substr($cancelled->id, 0, 8));
        $message = "Booking #{$shortRef} has been cancelled.";

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'status' => $cancelled->status,
            ]);
        }

        return back()->with('success', $message);
    }
}
