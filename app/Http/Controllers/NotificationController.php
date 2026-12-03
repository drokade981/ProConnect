<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

class NotificationController extends Controller
{
    /**
     * Mark notification as read and redirect to its booking detail page.
     */
    public function open(int $id): RedirectResponse
    {
        $notification = Notification::where('id', $id)
            ->where('user_id', Auth::id())
            ->firstOrFail();

        if (! $notification->read_at) {
            $notification->update(['read_at' => now()]);
        }

        $bookingId = $notification->data['booking_id'] ?? null;
        if ($bookingId) {
            return redirect()->route('bookings.show', $bookingId);
        }

        return redirect()->route('dashboard');
    }

    /**
     * Mark all unread notifications for the authenticated user as read.
     */
    public function markAllRead(): RedirectResponse
    {
        Notification::where('user_id', Auth::id())
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return back()->with('success', 'All notifications marked as read.');
    }
}
