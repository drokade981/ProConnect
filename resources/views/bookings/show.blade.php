<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Booking #{{ strtoupper(substr($booking->id, 0, 8)) }} Details
            </h2>
            <div class="flex items-center gap-3">
                @if ($isCustomer)
                    <a href="{{ route('bookings.my') }}" class="text-sm font-semibold text-indigo-600 hover:underline">&larr; My Bookings</a>
                @elseif (Auth::user()->role === 'provider')
                    <a href="{{ route('provider.requests') }}" class="text-sm font-semibold text-indigo-600 hover:underline">&larr; Job Requests</a>
                @endif
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <x-flash-toast />
            @if ($errors->any())
                <div class="p-4 rounded-xl bg-red-50 border border-red-200 text-red-700 text-sm">
                    <ul class="list-disc pl-5">
                        @foreach ($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @php
                $shortRef = strtoupper(substr($booking->id, 0, 8));
                $serviceName = $booking->items->first()?->service?->name ?? 'Hunar Service';
                $isCod = $booking->payment?->method === 'cash';
                $isPaid = $booking->payment?->status === 'captured';
                $isRefunded = $booking->payment?->status === 'refunded';
                $refundAmount = (float) ($booking->payment?->amount ?? $booking->total);
                $cancelledAt = ($booking->statusHistory->where('to_status', 'cancelled')->last()?->created_at ?? $booking->updated_at);
            @endphp

            <!-- Top Summary Card -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 booking-status-card status-{{ $booking->status }} p-6 flex flex-col md:flex-row md:items-center justify-between gap-6">
                <div class="space-y-2.5">
                    <div>
                        <div class="flex items-center gap-2.5 flex-wrap">
                            <h3 class="text-2xl font-bold text-gray-900">{{ $serviceName }}</h3>
                            <span class="booking-status-chip px-3 py-1 text-xs">
                                <span class="booking-status-dot"></span>
                                {{ str_replace('_', ' ', $booking->status) }}
                            </span>
                        </div>

                        <div class="flex items-center gap-1.5 text-xs text-gray-400 font-mono mt-0.5">
                            <span>#{{ $shortRef }}</span>
                            <button type="button"
                                    class="js-copy-booking-id inline-flex items-center gap-1 text-gray-400 hover:text-gray-600 transition"
                                    data-copy-text="#{{ $shortRef }}"
                                    title="Copy booking ID">
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z" />
                                </svg>
                                <span class="js-copy-label font-sans text-[11px]"></span>
                            </button>
                        </div>
                    </div>

                    <div class="space-y-1.5 text-sm text-gray-600">
                        <div class="flex items-center gap-2">
                            <svg class="w-4 h-4 text-gray-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                            </svg>
                            <span class="font-medium text-gray-800">{{ $booking->scheduled_start?->format('D, j M · g:i A') }}</span>
                        </div>
                        <div class="flex items-start gap-2">
                            <svg class="w-4 h-4 text-gray-400 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                            <span>{{ $booking->address?->line1 }} {{ $booking->address?->line2 }}, {{ $booking->address?->city?->name }} ({{ $booking->address?->pincode }})</span>
                        </div>
                    </div>
                </div>

                <div id="refund-status" class="bg-indigo-50 border border-indigo-100 rounded-xl p-4 min-w-[240px] space-y-2 text-sm">
                    <div class="flex items-baseline justify-between gap-4">
                        <span class="text-xs font-semibold uppercase tracking-wider text-indigo-900">Total</span>
                        <span class="text-2xl font-bold text-indigo-950 tabular-nums">₹{{ number_format((float) $booking->total, 2) }}</span>
                    </div>
                    @if ($isRefunded)
                        <div class="text-xs font-medium text-emerald-700 text-right">
                            Refund of ₹{{ number_format($refundAmount, 2) }} initiated &middot; 3–5 working days
                        </div>
                    @elseif ($booking->status === 'cancelled' && $isCod)
                        <div class="text-xs text-gray-500 text-right">COD cancelled</div>
                    @else
                        <div class="text-xs font-medium {{ $isPaid ? 'text-emerald-700' : 'text-amber-700' }} text-right">
                            {{ $isCod ? ($isPaid ? 'COD paid' : 'COD pending') : 'Paid online' }}
                        </div>
                    @endif

                    <details class="border-t border-indigo-200/80 pt-2">
                        <summary class="cursor-pointer select-none flex items-center justify-between text-xs text-indigo-800 font-medium list-none">
                            <span>Subtotal &amp; GST breakdown</span>
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                            </svg>
                        </summary>
                        <div class="mt-2 space-y-1 text-xs text-gray-600 tabular-nums">
                            <div class="flex justify-between">
                                <span>Subtotal</span>
                                <span class="font-semibold">₹{{ number_format((float) $booking->subtotal, 2) }}</span>
                            </div>
                            <div class="flex justify-between">
                                <span>GST (18%)</span>
                                <span class="font-semibold">₹{{ number_format((float) $booking->tax, 2) }}</span>
                            </div>
                            @if ((float) $booking->discount > 0)
                                <div class="flex justify-between text-emerald-700">
                                    <span>Referral Credits</span>
                                    <span class="font-semibold">-₹{{ number_format((float) $booking->discount, 2) }}</span>
                                </div>
                            @endif
                        </div>
                    </details>
                </div>
            </div>

            <!-- Live Service Request Tracker -->
            @php
                $trackerStages = [
                    ['key' => 'placed', 'label' => 'Request Placed'],
                    ['key' => 'searching', 'label' => 'Finding Pro'],
                    ['key' => 'accepted', 'label' => 'Pro Assigned'],
                    ['key' => 'in_progress', 'label' => 'In Progress'],
                    ['key' => 'completed', 'label' => 'Completed'],
                ];
                $currentStageIndex = match ($booking->status) {
                    'created', 'searching' => 1,
                    'assigned', 'accepted', 'en_route' => 2,
                    'in_progress' => 3,
                    'completed' => 4,
                    default => -1,
                };
                $isTrackingLive = in_array($booking->status, ['created', 'searching', 'assigned', 'accepted', 'en_route', 'in_progress'], true);
            @endphp
            <div id="track-request"
                 data-track-url="{{ route('bookings.track', $booking->id) }}"
                 data-current-status="{{ $booking->status }}"
                 class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 space-y-5">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h4 class="text-sm font-bold text-gray-900 flex items-center gap-2">
                            Live Service Request Tracker
                            @if ($isTrackingLive)
                                <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full bg-indigo-50 text-indigo-700 text-[11px] font-semibold">
                                    <span class="w-1.5 h-1.5 rounded-full bg-indigo-600 animate-pulse"></span>
                                    Live
                                </span>
                            @endif
                        </h4>
                        <p class="text-xs text-gray-500 mt-0.5">
                            @if ($booking->status === 'searching')
                                Notified {{ $booking->assignments->count() }} nearby verified professional(s). Waiting for acceptance.
                            @elseif (in_array($booking->status, ['assigned', 'accepted', 'en_route'], true))
                                {{ $booking->provider?->display_name ?? 'A professional' }} accepted your request and is scheduled to arrive.
                            @elseif ($booking->status === 'in_progress')
                                Service is currently in progress. Share your Completion OTP once finished.
                            @elseif ($booking->status === 'completed')
                                Service completed successfully.
                            @elseif ($booking->status === 'cancelled')
                                This service request was cancelled.
                            @endif
                        </p>
                    </div>
                    <button type="button"
                            id="js-refresh-track"
                            class="px-3 py-1.5 rounded-lg border border-gray-300 text-xs font-semibold text-gray-700 hover:bg-gray-50 transition">
                        Refresh Status
                    </button>
                </div>

                @if ($booking->status === 'cancelled' || $booking->status === 'failed')
                    <div class="p-3.5 rounded-lg bg-rose-50 border border-rose-200 text-rose-700 text-xs font-semibold">
                        Request {{ ucfirst($booking->status) }}
                        @if ($cancelledAt)
                            &middot; {{ $cancelledAt->format('D, j M · g:i A') }}
                        @endif
                    </div>
                @else
                    <div class="grid grid-cols-1 sm:grid-cols-5 gap-3">
                        @foreach ($trackerStages as $idx => $stage)
                            @php
                                $done = $idx < $currentStageIndex || ($booking->status === 'completed' && $idx === 4);
                                $active = $idx === $currentStageIndex && $booking->status !== 'completed';
                            @endphp
                            <div class="flex sm:flex-col items-center sm:items-start gap-3 sm:gap-1.5">
                                <div class="flex items-center gap-2 w-full">
                                    <span class="w-6 h-6 rounded-full flex items-center justify-center text-xs font-bold shrink-0 {{ $done ? 'bg-emerald-600 text-white' : ($active ? 'bg-indigo-600 text-white ring-4 ring-indigo-100' : 'bg-gray-200 text-gray-500') }}">
                                        @if ($done)
                                            &#10003;
                                        @else
                                            {{ $idx + 1 }}
                                        @endif
                                    </span>
                                    @if ($idx < 4)
                                        <div class="hidden sm:block h-0.5 flex-1 {{ $done ? 'bg-emerald-500' : 'bg-gray-200' }}"></div>
                                    @endif
                                </div>
                                <span class="text-xs font-semibold {{ $done ? 'text-emerald-700' : ($active ? 'text-indigo-700' : 'text-gray-400') }}">
                                    {{ $stage['label'] }}
                                </span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            <!-- Customer & Provider Info + Actions -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 space-y-2 text-sm">
                    <h4 class="text-xs font-bold uppercase tracking-wider text-gray-500">Customer Details</h4>
                    <div class="font-bold text-gray-900 text-base">{{ $booking->customer?->full_name }}</div>
                    <div class="text-gray-600 font-mono">{{ $booking->customer?->phone }}</div>
                    @if ($booking->customer_notes)
                        <div class="text-xs text-gray-500 pt-1">Notes: {{ $booking->customer_notes }}</div>
                    @endif
                    @if ($isCustomer && $booking->status !== 'completed' && $booking->status !== 'cancelled')
                        <div class="mt-3 flex flex-wrap items-center gap-3">
                            <div class="inline-block px-3 py-1.5 rounded-lg bg-slate-900 text-white text-xs font-mono">
                                Your Completion OTP: <strong>{{ $booking->completion_otp }}</strong>
                            </div>
                            @if (in_array($booking->status, ['created', 'searching', 'assigned', 'accepted'], true))
                                <form method="POST" action="{{ route('bookings.cancel', $booking->id) }}"
                                      onsubmit="return confirm('Are you sure you want to cancel this booking?');">
                                    @csrf
                                    <button type="submit"
                                            class="px-3.5 py-1.5 rounded-lg bg-rose-600 hover:bg-rose-500 text-white text-xs font-bold transition">
                                        Cancel Booking
                                    </button>
                                </form>
                            @endif
                        </div>
                    @endif
                </div>

                <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 space-y-3 text-sm">
                    <h4 class="text-xs font-bold uppercase tracking-wider text-gray-500">Assigned Professional</h4>
                    @if ($booking->status === 'cancelled')
                        <div class="text-rose-700 font-semibold">
                            Cancelled by you
                            @if ($cancelledAt)
                                <span class="text-gray-500 font-normal">&middot; {{ $cancelledAt->format('d M Y, h:i A') }}</span>
                            @endif
                        </div>
                    @elseif ($booking->provider)
                        <div class="font-bold text-indigo-700 text-base">{{ $booking->provider->display_name }}</div>
                        <div class="text-gray-600 font-mono">{{ $booking->provider->user?->phone }}</div>
                    @else
                        <div class="text-amber-700 font-semibold">Waiting for a verified professional to accept...</div>
                    @endif

                    @if ($providerOffer && $booking->status === 'searching')
                        <div class="flex gap-2 pt-2">
                            <form method="POST" action="{{ route('provider.requests.accept', $providerOffer->id) }}">
                                @csrf
                                <button type="submit" class="px-4 py-2 rounded-lg bg-emerald-600 text-white text-xs font-bold uppercase">
                                    Accept Request
                                </button>
                            </form>
                            <form method="POST" action="{{ route('provider.requests.reject', $providerOffer->id) }}">
                                @csrf
                                <button type="submit" class="px-4 py-2 rounded-lg bg-gray-200 text-gray-700 text-xs font-bold uppercase">
                                    Decline
                                </button>
                            </form>
                        </div>
                    @endif

                    @if ($isAssignedProvider && $booking->status === 'accepted')
                        <form method="POST" action="{{ route('provider.bookings.start', $booking->id) }}" class="pt-2">
                            @csrf
                            <button type="submit" class="px-4 py-2 rounded-lg bg-indigo-600 text-white text-xs font-bold uppercase">
                                Start Service
                            </button>
                        </form>
                    @endif

                    @if ($isAssignedProvider && in_array($booking->status, ['accepted', 'in_progress'], true))
                        <form method="POST" action="{{ route('provider.bookings.complete', $booking->id) }}" class="pt-2 flex flex-wrap items-center gap-2">
                            @csrf
                            <input type="text" name="completion_otp" maxlength="4" required placeholder="4-digit OTP" class="w-28 rounded-lg border-gray-300 text-xs font-mono" />
                            @if ($isCod && ! $isPaid)
                                <label class="inline-flex items-center gap-1 text-xs font-semibold text-gray-700">
                                    <input type="checkbox" name="cod_collected" value="1" required class="rounded text-emerald-600" />
                                    COD Collected
                                </label>
                            @endif
                            <button type="submit" class="px-4 py-2 rounded-lg bg-emerald-600 text-white text-xs font-bold uppercase">
                                Complete Service
                            </button>
                        </form>
                    @endif
                </div>
            </div>

            <!-- Status Timeline -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                <h4 class="text-xs font-bold uppercase tracking-wider text-gray-500 mb-4">Booking Activity Timeline</h4>
                <div class="space-y-3 text-xs">
                    @forelse ($booking->statusHistory->sortByDesc('changed_at') as $hist)
                        <div class="flex items-center justify-between py-2 border-b border-gray-100">
                            <div>
                                <span class="font-bold uppercase text-indigo-700">{{ str_replace('_', ' ', $hist->to_status) }}</span>
                                <span class="text-gray-500">from {{ str_replace('_', ' ', $hist->from_status) }}</span>
                            </div>
                            <span class="font-mono text-gray-500">{{ $hist->changed_at?->format('d M Y, h:i A') }}</span>
                        </div>
                    @empty
                        <p class="text-gray-500 italic">No status transitions logged yet.</p>
                    @endforelse
                </div>
            </div>

            @if ($isCustomer)
                <div id="help" class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 space-y-4">
                    <div class="flex items-center justify-between gap-4">
                        <div>
                            <h4 class="text-sm font-bold text-gray-900">Need Help with This Booking?</h4>
                            <p class="text-xs text-gray-500">Raise a support ticket and our team will resolve your issue.</p>
                        </div>
                        @if ($booking->status === 'completed')
                            <a href="{{ route('bookings.invoice', $booking->id) }}"
                               class="px-3 py-1.5 rounded-lg border border-gray-300 text-xs font-semibold text-gray-700 hover:bg-gray-50 transition">
                                View Invoice
                            </a>
                        @endif
                    </div>

                    <form method="POST" action="{{ route('bookings.help', $booking->id) }}" class="grid grid-cols-1 md:grid-cols-4 gap-3 items-end">
                        @csrf
                        <div>
                            <label for="help_category" class="block text-xs font-semibold text-gray-600 mb-1">Issue Type</label>
                            <select id="help_category" name="category" class="w-full rounded-lg border-gray-300 text-xs">
                                <option value="refund">Refund / Payment</option>
                                <option value="no_show">Professional Delay / No-show</option>
                                <option value="quality">Service Quality</option>
                                <option value="pricing">Pricing / Invoice</option>
                                <option value="damage">Damage</option>
                                <option value="other">Other</option>
                            </select>
                        </div>
                        <div class="md:col-span-2">
                            <label for="help_description" class="block text-xs font-semibold text-gray-600 mb-1">Describe your issue</label>
                            <input id="help_description" name="description" type="text" required placeholder="Tell us how we can help..."
                                   class="w-full rounded-lg border-gray-300 text-xs" />
                        </div>
                        <div>
                            <button type="submit"
                                    class="w-full px-4 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-semibold transition">
                                Submit Help Request
                            </button>
                        </div>
                    </form>
                </div>
            @endif
        </div>
    </div>

    <script>
        document.querySelectorAll('.js-copy-booking-id').forEach((btn) => {
            btn.addEventListener('click', async () => {
                const text = btn.getAttribute('data-copy-text');
                if (!text) return;
                try {
                    await navigator.clipboard.writeText(text);
                    const label = btn.querySelector('.js-copy-label');
                    if (label) {
                        label.textContent = 'Copied';
                        setTimeout(() => { label.textContent = ''; }, 1500);
                    }
                } catch (e) {}
            });
        });

        (function () {
            const tracker = document.getElementById('track-request');
            const refreshBtn = document.getElementById('js-refresh-track');
            if (!tracker) return;

            const trackUrl = tracker.getAttribute('data-track-url');
            const initialStatus = tracker.getAttribute('data-current-status');

            async function checkStatus(manual) {
                if (!trackUrl) return;
                try {
                    const res = await fetch(trackUrl, { headers: { 'Accept': 'application/json' } });
                    const data = await res.json();
                    if (data && data.status && (data.status !== initialStatus || manual)) {
                        window.location.reload();
                    }
                } catch (e) {}
            }

            refreshBtn?.addEventListener('click', () => checkStatus(true));

            if (['created', 'searching', 'assigned', 'accepted', 'en_route', 'in_progress'].includes(initialStatus)) {
                setInterval(() => checkStatus(false), 10000);
            }
        })();
    </script>
</x-app-layout>
