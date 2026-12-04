<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                My Bookings
            </h2>
            <a href="{{ route('bookings.create') }}" class="px-4 py-2 rounded-lg bg-indigo-600 text-white text-xs font-bold uppercase tracking-wider hover:bg-indigo-500 transition">
                + Book New Service
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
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

            <div class="space-y-4">
                @forelse ($bookings as $booking)
                    @php
                        $shortRef = strtoupper(substr($booking->id, 0, 8));
                        $serviceName = $booking->items->first()?->service?->name ?? 'Hunar Service';
                        $isCod = $booking->payment?->method === 'cash';
                        $isPaid = $booking->payment?->status === 'captured';
                        $isRefunded = $booking->payment?->status === 'refunded';
                        $refundAmount = (float) ($booking->payment?->amount ?? $booking->total);
                        $cancelledAt = ($booking->statusHistory->where('to_status', 'cancelled')->last()?->created_at ?? $booking->updated_at);
                        $canCancel = in_array($booking->status, ['created', 'searching', 'assigned', 'accepted'], true);
                        $statusBadgeClass = match ($booking->status) {
                            'completed' => 'bg-emerald-100 text-emerald-700',
                            'searching' => 'bg-amber-100 text-amber-800',
                            'cancelled', 'failed' => 'bg-rose-100 text-rose-700',
                            default => 'bg-indigo-100 text-indigo-700',
                        };
                        $paymentBadgeClass = $isRefunded
                            ? 'bg-emerald-50 text-emerald-700 border border-emerald-200'
                            : ($booking->status === 'cancelled' && $isCod
                                ? 'bg-gray-100 text-gray-600 border border-gray-200'
                                : ($isPaid ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-amber-50 text-amber-700 border border-amber-200'));
                        $paymentBadgeLabel = $isRefunded
                            ? 'Refund Initiated'
                            : ($booking->status === 'cancelled' && $isCod
                                ? 'COD Cancelled'
                                : ($isCod ? ($isPaid ? 'COD Paid' : 'COD Pending') : 'Paid Online'));
                    @endphp
                    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 flex flex-col md:flex-row md:items-center justify-between gap-4">
                        <div class="space-y-1.5">
                            <div class="flex items-center gap-2.5 flex-wrap">
                                <h3 class="text-lg font-bold text-gray-900">{{ $serviceName }}</h3>
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase {{ $statusBadgeClass }}">
                                    {{ str_replace('_', ' ', $booking->status) }}
                                </span>
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase {{ $paymentBadgeClass }}">
                                    {{ $paymentBadgeLabel }}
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

                            <p class="text-xs text-gray-600">
                                Scheduled: <strong>{{ $booking->scheduled_start?->format('d M Y, h:i A') }}</strong> &middot;
                                Address: {{ $booking->address?->line1 }}, {{ $booking->address?->city?->name }}
                            </p>
                            <p class="text-xs text-gray-600">
                                @if ($booking->status === 'cancelled')
                                    <span class="text-rose-700 font-semibold">Cancelled by you</span>
                                    @if ($cancelledAt)
                                        &middot; {{ $cancelledAt->format('d M Y, h:i A') }}
                                    @endif
                                @elseif ($booking->provider)
                                    Professional:
                                    <strong class="text-indigo-700">{{ $booking->provider->display_name }}</strong>
                                    ({{ $booking->provider->user?->phone }})
                                @else
                                    Professional:
                                    <span class="text-amber-700 font-semibold">Searching nearby verified professionals...</span>
                                @endif
                            </p>
                            @if ($isRefunded)
                                <p class="text-xs text-emerald-700 font-medium">
                                    Refund of ₹{{ number_format($refundAmount, 2) }} initiated &middot; 3–5 working days
                                </p>
                            @endif
                        </div>

                        <div class="text-left md:text-right space-y-2 shrink-0">
                            <div class="text-xl font-extrabold text-gray-900 font-mono">
                                ₹{{ number_format((float) $booking->total, 2) }}
                            </div>
                            <div class="text-[11px] text-gray-500">
                                Subtotal ₹{{ number_format((float) $booking->subtotal, 2) }} + GST ₹{{ number_format((float) $booking->tax, 2) }}
                            </div>
                            @if ($booking->status !== 'completed' && $booking->status !== 'cancelled')
                                <div class="inline-block px-3 py-1 rounded-lg bg-slate-900 text-white text-xs font-mono">
                                    Completion OTP: <strong>{{ $booking->completion_otp }}</strong>
                                </div>
                            @endif
                            <div class="flex flex-wrap items-center md:justify-end gap-2 pt-1">
                                <a href="{{ route('bookings.show', $booking->id) }}"
                                   class="px-3 py-1.5 rounded-lg border border-gray-300 text-xs font-semibold text-gray-700 hover:bg-gray-50 transition">
                                    View Details
                                </a>
                                @if ($canCancel)
                                    <form method="POST" action="{{ route('bookings.cancel', $booking->id) }}"
                                          onsubmit="return confirm('Are you sure you want to cancel this booking?');">
                                        @csrf
                                        <button type="submit"
                                                class="px-3 py-1.5 rounded-lg bg-rose-600 hover:bg-rose-500 text-white text-xs font-bold transition">
                                            Cancel Booking
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="bg-white rounded-xl p-12 text-center text-gray-500 border border-gray-200 space-y-3">
                        <p>You have no customer bookings yet. <a href="{{ route('bookings.create') }}" class="text-indigo-600 font-bold hover:underline">Book your first service &rarr;</a></p>
                        @if (Auth::user()->role === 'provider')
                            <p class="text-xs text-gray-500">
                                Logged in as a <strong>Provider</strong>? View incoming customer requests at
                                <a href="{{ route('provider.requests') }}" class="text-indigo-600 font-bold hover:underline">Job Requests &rarr;</a>
                            </p>
                        @endif
                    </div>
                @endforelse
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
