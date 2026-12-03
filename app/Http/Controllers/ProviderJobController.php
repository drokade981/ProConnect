<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\BookingAssignment;
use App\Models\Notification;
use App\Models\Provider;
use App\Services\BookingDispatchService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ProviderJobController extends Controller
{
    public function index(): View
    {
        $provider = Provider::where('user_id', Auth::id())->firstOrFail();

        $offeredAssignments = BookingAssignment::with(['booking.items.service', 'booking.customer', 'booking.address.city', 'booking.payment'])
            ->where('provider_id', $provider->user_id)
            ->where('status', 'offered')
            ->latest('offered_at')
            ->get();

        $pastAssignments = BookingAssignment::with(['booking.items.service'])
            ->where('provider_id', $provider->user_id)
            ->whereIn('status', ['cancelled', 'rejected', 'expired'])
            ->latest('responded_at')
            ->take(10)
            ->get();

        $myBookings = Booking::with(['items.service', 'customer', 'address.city', 'payment'])
            ->where('provider_id', $provider->user_id)
            ->latest()
            ->get();

        $notifications = Notification::where('user_id', Auth::id())
            ->latest()
            ->take(15)
            ->get();

        return view('provider.requests', compact(
            'provider',
            'offeredAssignments',
            'pastAssignments',
            'myBookings',
            'notifications'
        ));
    }

    public function accept(string $assignmentId, BookingDispatchService $dispatchService): RedirectResponse
    {
        $provider = Provider::where('user_id', Auth::id())->firstOrFail();
        $booking = $dispatchService->acceptAssignment($provider, $assignmentId);
        $shortRef = strtoupper(substr($booking->id, 0, 8));

        return back()->with('success', "Request #{$shortRef} accepted! Other provider offers were automatically cancelled.");
    }

    public function reject(string $assignmentId, BookingDispatchService $dispatchService): RedirectResponse
    {
        $provider = Provider::where('user_id', Auth::id())->firstOrFail();
        $dispatchService->rejectAssignment($provider, $assignmentId);

        return back()->with('success', 'Request declined.');
    }

    public function start(string $bookingId, BookingDispatchService $dispatchService): RedirectResponse
    {
        $provider = Provider::where('user_id', Auth::id())->firstOrFail();
        $dispatchService->startService($provider, $bookingId);

        return back()->with('success', 'Service marked as in progress.');
    }

    public function complete(Request $request, string $bookingId, BookingDispatchService $dispatchService): RedirectResponse
    {
        $validated = $request->validate([
            'completion_otp' => ['required', 'digits:4'],
            'cod_collected' => ['nullable', 'boolean'],
        ]);

        $provider = Provider::where('user_id', Auth::id())->firstOrFail();
        $codCollected = $request->boolean('cod_collected', true);
        $booking = $dispatchService->completeService($provider, $bookingId, $validated['completion_otp'], $codCollected);

        $msg = $booking->payment && $booking->payment->method === 'cash'
            ? 'Service completed and COD payment marked as collected!'
            : 'Service completed!';

        return back()->with('success', $msg);
    }
}
