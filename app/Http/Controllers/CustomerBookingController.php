<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\BookingStatusHistory;
use App\Models\Category;
use App\Models\City;
use App\Models\Notification;
use App\Models\Review;
use App\Models\Service;
use App\Models\SupportTicket;
use App\Models\SupportTicketMessage;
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

        $bookings = Booking::with(['items.service', 'provider.user', 'payment', 'address.city', 'statusHistory', 'review'])
            ->where('customer_id', Auth::id())
            ->latest()
            ->get();

        return view('bookings.index', compact('bookings'));
    }

    public function trackPage(): View|RedirectResponse
    {
        if (Auth::user()?->role === 'provider') {
            return redirect()->route('provider.requests');
        }

        $allBookings = Booking::with(['items.service', 'provider.user', 'assignments', 'address.city', 'statusHistory'])
            ->where('customer_id', Auth::id())
            ->latest()
            ->take(15)
            ->get();

        $activeStatuses = ['created', 'searching', 'assigned', 'accepted', 'en_route', 'in_progress'];
        $activeBookings = $allBookings->filter(fn ($b) => in_array($b->status, $activeStatuses, true))->values();
        $recentBookings = $allBookings->reject(fn ($b) => in_array($b->status, $activeStatuses, true))->values();

        $disputes = SupportTicket::with(['booking.items.service', 'assignedToUser', 'messages.sender'])
            ->where('raised_by', Auth::id())
            ->latest()
            ->get();

        return view('bookings.track', compact('activeBookings', 'recentBookings', 'disputes'));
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

    public function track(string $booking): JsonResponse
    {
        $bookingModel = Booking::with(['provider.user', 'assignments'])->findOrFail($booking);
        $user = Auth::user();

        $isAuthorized = $bookingModel->customer_id === $user->id
            || $bookingModel->provider_id === $user->id
            || $bookingModel->assignments->contains('provider_id', $user->id)
            || in_array($user->role, ['admin', 'support'], true);

        abort_unless($isAuthorized, 403);

        return response()->json([
            'status' => $bookingModel->status,
            'status_label' => ucfirst(str_replace('_', ' ', $bookingModel->status)),
            'provider_name' => $bookingModel->provider?->display_name,
            'provider_phone' => $bookingModel->provider?->user?->phone,
            'updated_at' => $bookingModel->updated_at?->toIso8601String(),
        ]);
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

    public function rate(Request $request, string $booking): RedirectResponse
    {
        $validated = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['nullable', 'string', 'max:500'],
        ]);

        $bookingModel = Booking::with('provider')->findOrFail($booking);
        abort_unless($bookingModel->customer_id === Auth::id(), 403);

        if ($bookingModel->status !== 'completed') {
            return back()->withErrors(['rating' => 'You can only rate completed services.']);
        }

        Review::updateOrCreate(
            ['booking_id' => $bookingModel->id],
            [
                'customer_id' => Auth::id(),
                'provider_id' => $bookingModel->provider_id,
                'rating' => (int) $validated['rating'],
                'comment' => $validated['comment'] ?? null,
            ]
        );

        if ($bookingModel->provider) {
            $avg = Review::where('provider_id', $bookingModel->provider_id)->avg('rating');
            $count = Review::where('provider_id', $bookingModel->provider_id)->count();
            $bookingModel->provider->update([
                'rating_avg' => round((float) $avg, 2),
                'rating_count' => $count,
            ]);
        }

        return back()->with('success', 'Thank you for rating this service!');
    }

    public function reschedule(Request $request, string $booking): RedirectResponse
    {
        $validated = $request->validate([
            'scheduled_start' => ['required', 'date', 'after:now'],
        ]);

        $bookingModel = Booking::with('items.service')->findOrFail($booking);
        abort_unless($bookingModel->customer_id === Auth::id(), 403);

        if (! in_array($bookingModel->status, ['created', 'searching', 'assigned', 'accepted'], true)) {
            return back()->withErrors(['scheduled_start' => 'This booking can no longer be rescheduled.']);
        }

        $duration = $bookingModel->items->first()?->service?->duration_min ?? 45;
        $newStart = now()->parse($validated['scheduled_start']);

        $bookingModel->update([
            'scheduled_start' => $newStart,
            'scheduled_end' => $newStart->copy()->addMinutes($duration),
        ]);

        BookingStatusHistory::create([
            'booking_id' => $bookingModel->id,
            'from_status' => $bookingModel->status,
            'to_status' => $bookingModel->status,
            'changed_by' => Auth::id(),
            'note' => 'Rescheduled by customer to ' . $newStart->format('d M Y, h:i A'),
        ]);

        return back()->with('success', 'Booking rescheduled to ' . $newStart->format('D, j M · g:i A') . '.');
    }

    public function invoice(string $booking): View
    {
        $bookingModel = Booking::with(['items.service', 'customer', 'provider.user', 'payment', 'address.city'])
            ->findOrFail($booking);

        $user = Auth::user();
        abort_unless(
            $bookingModel->customer_id === $user->id
            || $bookingModel->provider_id === $user->id
            || in_array($user->role, ['admin', 'support'], true),
            403
        );

        return view('bookings.invoice', ['booking' => $bookingModel]);
    }

    public function help(Request $request, string $booking): RedirectResponse
    {
        $validated = $request->validate([
            'category' => ['required', 'in:quality,pricing,no_show,damage,refund,other'],
            'description' => ['required', 'string', 'max:1000'],
        ]);

        $bookingModel = Booking::findOrFail($booking);
        abort_unless($bookingModel->customer_id === Auth::id(), 403);

        SupportTicket::create([
            'booking_id' => $bookingModel->id,
            'raised_by' => Auth::id(),
            'category' => $validated['category'],
            'description' => $validated['description'],
            'status' => 'open',
        ]);

        return back()->with('success', 'Help request submitted! Our support team will reach out shortly.');
    }

    public function reopenTicket(Request $request, string $ticket): RedirectResponse
    {
        $ticketModel = SupportTicket::findOrFail($ticket);
        abort_unless($ticketModel->raised_by === Auth::id(), 403);

        if (! in_array($ticketModel->status, ['resolved', 'closed'], true)) {
            return back()->withErrors(['ticket' => 'Only resolved or closed tickets can be reopened.']);
        }

        $validated = $request->validate([
            'message' => ['required', 'string', 'min:3', 'max:1000'],
        ], [
            'message.required' => 'Please enter a reason for reopening this ticket.',
        ]);

        $ticketModel->update([
            'status' => 'open',
            'resolved_at' => null,
        ]);

        SupportTicketMessage::create([
            'support_ticket_id' => $ticketModel->id,
            'sender_id' => Auth::id(),
            'sender_role' => 'customer',
            'action' => 'reopened',
            'message' => trim($validated['message']),
        ]);

        $shortRef = strtoupper(substr($ticketModel->id, 0, 8));

        return back()->with('success', "Ticket #{$shortRef} has been reopened.");
    }
}
