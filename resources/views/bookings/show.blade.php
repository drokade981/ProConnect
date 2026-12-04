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
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 flex flex-col md:flex-row md:items-center justify-between gap-6">
                <div class="space-y-2">
                    <div class="flex items-center gap-2.5 flex-wrap">
                        <h3 class="text-2xl font-bold text-gray-900">{{ $serviceName }}</h3>
                        <span class="px-3 py-1 rounded-full text-xs font-bold uppercase {{ $booking->status === 'completed' ? 'bg-emerald-100 text-emerald-700' : ($booking->status === 'searching' ? 'bg-amber-100 text-amber-800' : (in_array($booking->status, ['cancelled', 'failed'], true) ? 'bg-rose-100 text-rose-700' : 'bg-indigo-100 text-indigo-700')) }}">
                            {{ str_replace('_', ' ', $booking->status) }}
                        </span>
                        <span class="px-3 py-1 rounded-full text-xs font-bold uppercase {{ $isRefunded ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : ($booking->status === 'cancelled' && $isCod ? 'bg-gray-100 text-gray-600 border border-gray-200' : ($isPaid ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-amber-50 text-amber-700 border border-amber-200')) }}">
                            {{ $isRefunded ? 'Refund Initiated' : ($booking->status === 'cancelled' && $isCod ? 'COD Cancelled' : ($isCod ? ($isPaid ? 'COD Paid' : 'COD Pending') : 'Paid Online')) }}
                        </span>
                    </div>

                    <div class="flex items-center gap-1.5 text-xs text-gray-400 font-mono">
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

                    @if ($isRefunded)
                        <p class="text-sm text-emerald-700 font-medium">
                            Refund of ₹{{ number_format($refundAmount, 2) }} initiated &middot; 3–5 working days
                        </p>
                    @endif

                    <p class="text-sm text-gray-600">
                        Scheduled: <strong>{{ $booking->scheduled_start?->format('d M Y, h:i A') }}</strong>
                    </p>
                    <p class="text-sm text-gray-600">
                        Address: {{ $booking->address?->line1 }} {{ $booking->address?->line2 }}, {{ $booking->address?->city?->name }} ({{ $booking->address?->pincode }})
                    </p>
                </div>

                <div class="bg-indigo-50 border border-indigo-100 rounded-xl p-4 min-w-[230px] space-y-1.5 text-sm">
                    <div class="flex justify-between text-gray-600">
                        <span>Subtotal</span>
                        <span class="font-mono font-semibold">₹{{ number_format((float) $booking->subtotal, 2) }}</span>
                    </div>
                    <div class="flex justify-between text-gray-600">
                        <span>GST (18%)</span>
                        <span class="font-mono font-semibold">₹{{ number_format((float) $booking->tax, 2) }}</span>
                    </div>
                    <div class="border-t border-indigo-200 pt-1.5 flex justify-between font-extrabold text-indigo-950 text-base">
                        <span>Total</span>
                        <span class="font-mono">₹{{ number_format((float) $booking->total, 2) }}</span>
                    </div>
                </div>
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
    </script>
</x-app-layout>
