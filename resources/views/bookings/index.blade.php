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
                        $firstItem = $booking->items->first();
                        $serviceId = $firstItem?->service_id;
                        $serviceName = $firstItem?->service?->name ?? 'Hunar Service';
                        $isCod = $booking->payment?->method === 'cash';
                        $isPaid = $booking->payment?->status === 'captured';
                        $isRefunded = $booking->payment?->status === 'refunded';
                        $refundAmount = (float) ($booking->payment?->amount ?? $booking->total);
                        $cancelledAt = ($booking->statusHistory->where('to_status', 'cancelled')->last()?->created_at ?? $booking->updated_at);
                        $canCancel = in_array($booking->status, ['created', 'searching', 'assigned', 'accepted'], true);
                        $canReschedule = in_array($booking->status, ['created', 'searching', 'assigned', 'accepted'], true);
                        $isCompleted = $booking->status === 'completed';
                        $isCancelled = in_array($booking->status, ['cancelled', 'failed'], true);
                        $isActiveOrUpcoming = ! $isCompleted && ! $isCancelled;
                        $providerPhone = $booking->provider?->user?->phone;

                        $shortAddress = collect([
                            \Illuminate\Support\Str::limit($booking->address?->line1, 28),
                            $booking->address?->city?->name,
                        ])->filter()->implode(', ');

                        $providerName = $booking->provider?->display_name;
                        $providerInitials = $providerName
                            ? collect(explode(' ', trim($providerName)))->filter()->take(2)->map(fn ($p) => strtoupper(substr($p, 0, 1)))->implode('')
                            : '';
                        $providerRating = number_format((float) ($booking->provider?->rating_avg ?? 4.8), 1);
                    @endphp
                    <div class="bg-white rounded-xl shadow-sm border border-gray-200 booking-status-card status-{{ $booking->status }} p-6 flex flex-col md:flex-row md:items-center justify-between gap-5">
                        <div class="space-y-2.5">
                            <div>
                                <div class="flex items-center gap-2.5 flex-wrap">
                                    <h3 class="text-lg font-bold text-gray-900">{{ $serviceName }}</h3>
                                    <span class="booking-status-chip px-2.5 py-0.5 text-[11px]">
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

                            <div class="space-y-1.5 text-xs text-gray-600">
                                <!-- Line 1: Calendar -->
                                <div class="flex items-center gap-2">
                                    <svg class="w-4 h-4 text-gray-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                    </svg>
                                    <span class="font-medium text-gray-800">{{ $booking->scheduled_start?->format('D, j M · g:i A') }}</span>
                                </div>

                                <!-- Line 2: Pin + Shortened Address -->
                                <div class="flex items-center gap-2">
                                    <svg class="w-4 h-4 text-gray-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                                    </svg>
                                    <span>{{ $shortAddress }}</span>
                                </div>

                                <!-- Line 3: Person / Provider Avatar, Name & Rating -->
                                <div class="flex items-center gap-2">
                                    <svg class="w-4 h-4 text-gray-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                    </svg>
                                    @if ($booking->status === 'cancelled')
                                        <span class="text-rose-700 font-semibold">Cancelled by you</span>
                                        @if ($cancelledAt)
                                            <span class="text-gray-500">&middot; {{ $cancelledAt->format('D, j M · g:i A') }}</span>
                                        @endif
                                    @elseif ($booking->provider)
                                        <span class="inline-flex items-center gap-1.5">
                                            <span class="w-5 h-5 rounded-full bg-indigo-100 text-indigo-700 text-[10px] font-bold inline-flex items-center justify-center">
                                                {{ $providerInitials }}
                                            </span>
                                            <span class="font-semibold text-gray-800">{{ $providerName }}</span>
                                            <span class="text-amber-500 font-semibold">★ {{ $providerRating }}</span>
                                        </span>
                                    @else
                                        <span class="text-amber-700 font-medium">Searching nearby verified professionals...</span>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <div class="text-left md:text-right space-y-2 shrink-0">
                            <div>
                                <div class="text-xl font-bold text-gray-900 tabular-nums">
                                    ₹{{ number_format((float) $booking->total, 2) }}
                                </div>
                                @if ($isRefunded)
                                    <div class="text-[11px] font-medium text-emerald-700 mt-0.5">
                                        Refund of ₹{{ number_format($refundAmount, 2) }} initiated &middot; 3–5 working days
                                    </div>
                                @elseif ($booking->status === 'cancelled' && $isCod)
                                    <div class="text-[11px] text-gray-500 mt-0.5">COD cancelled</div>
                                @else
                                    <div class="text-[11px] font-medium {{ $isPaid ? 'text-emerald-700' : 'text-amber-700' }} mt-0.5">
                                        {{ $isCod ? ($isPaid ? 'COD paid' : 'COD pending') : 'Paid online' }}
                                    </div>
                                @endif
                            </div>

                            <details class="text-xs text-gray-500 md:inline-block text-left">
                                <summary class="cursor-pointer select-none inline-flex items-center gap-1 text-[11px] text-gray-500 hover:text-gray-700 list-none">
                                    <span>Price breakdown</span>
                                    <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                                    </svg>
                                </summary>
                                <div class="mt-1.5 p-2.5 rounded-lg bg-gray-50 border border-gray-200 space-y-1 text-[11px] min-w-[190px] tabular-nums">
                                    <div class="flex justify-between gap-4">
                                        <span>Subtotal</span>
                                        <span>₹{{ number_format((float) $booking->subtotal, 2) }}</span>
                                    </div>
                                    <div class="flex justify-between gap-4">
                                        <span>GST (18%)</span>
                                        <span>₹{{ number_format((float) $booking->tax, 2) }}</span>
                                    </div>
                                    @if ((float) $booking->discount > 0)
                                        <div class="flex justify-between gap-4 text-emerald-700">
                                            <span>Credits</span>
                                            <span>-₹{{ number_format((float) $booking->discount, 2) }}</span>
                                        </div>
                                    @endif
                                </div>
                            </details>

                            @if ($booking->status !== 'completed' && $booking->status !== 'cancelled')
                                <div>
                                    <div class="inline-block px-3 py-1 rounded-lg bg-slate-900 text-white text-xs font-mono">
                                        Completion OTP: <strong>{{ $booking->completion_otp }}</strong>
                                    </div>
                                </div>
                            @endif

                            <div class="flex flex-wrap items-center md:justify-end gap-2 pt-1">
                                @if ($isCompleted)
                                    @if (! $booking->review)
                                        <form method="POST" action="{{ route('bookings.rate', $booking->id) }}" class="inline-flex items-center gap-1.5 flex-wrap">
                                            @csrf
                                            <div class="inline-flex items-center gap-0.5 px-2 py-1 rounded-lg bg-amber-50 border border-amber-200" aria-label="Rate 1 to 5 stars">
                                                @for ($star = 1; $star <= 5; $star++)
                                                    <button type="submit"
                                                            name="rating"
                                                            value="{{ $star }}"
                                                            title="Rate {{ $star }} star{{ $star > 1 ? 's' : '' }}"
                                                            class="js-star-btn text-amber-400 hover:text-amber-500 text-base leading-none transition focus:outline-none">
                                                        &#9733;
                                                    </button>
                                                @endfor
                                            </div>
                                            <button type="submit" name="rating" value="5"
                                                    class="px-3 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-semibold transition">
                                                Rate service
                                            </button>
                                        </form>
                                    @else
                                        <span class="px-2.5 py-1 rounded-lg bg-amber-50 border border-amber-200 text-amber-700 text-xs font-semibold">
                                            ★ {{ $booking->review->rating }}/5 Rated
                                        </span>
                                    @endif

                                    <a href="{{ route('bookings.create', ['service_id' => $serviceId]) }}"
                                       class="{{ $booking->review ? 'bg-indigo-600 hover:bg-indigo-500 text-white' : 'border border-gray-300 text-gray-700 hover:bg-gray-50' }} px-3 py-1.5 rounded-lg text-xs font-semibold transition">
                                        Book again
                                    </a>
                                    <a href="{{ route('bookings.invoice', $booking->id) }}"
                                       class="px-3 py-1.5 rounded-lg border border-gray-300 text-xs font-semibold text-gray-700 hover:bg-gray-50 transition">
                                        Invoice
                                    </a>
                                @elseif ($isActiveOrUpcoming)
                                    <a href="{{ route('bookings.show', $booking->id) }}"
                                       class="px-3 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-semibold transition">
                                        Track professional
                                    </a>
                                    @if ($providerPhone)
                                        <a href="tel:{{ $providerPhone }}"
                                           class="px-3 py-1.5 rounded-lg border border-gray-300 text-xs font-semibold text-gray-700 hover:bg-gray-50 transition">
                                            Call
                                        </a>
                                    @else
                                        <span class="px-3 py-1.5 rounded-lg border border-gray-200 text-xs font-semibold text-gray-400 cursor-not-allowed"
                                              title="Available once a professional accepts">
                                            Call
                                        </span>
                                    @endif
                                    @if ($canReschedule)
                                        <button type="button"
                                                onclick="document.getElementById('reschedule-box-{{ $booking->id }}').classList.toggle('hidden')"
                                                class="px-3 py-1.5 rounded-lg border border-gray-300 text-xs font-semibold text-gray-700 hover:bg-gray-50 transition">
                                            Reschedule
                                        </button>
                                    @endif
                                    @if ($canCancel)
                                        <form method="POST" action="{{ route('bookings.cancel', $booking->id) }}"
                                              onsubmit="return confirm('Are you sure you want to cancel this booking?');">
                                            @csrf
                                            <button type="submit"
                                                    class="px-3 py-1.5 rounded-lg border border-rose-300 text-rose-600 hover:bg-rose-50 text-xs font-semibold transition">
                                                Cancel
                                            </button>
                                        </form>
                                    @endif
                                @elseif ($isCancelled)
                                    <a href="{{ route('bookings.create', ['service_id' => $serviceId]) }}"
                                       class="px-3 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-semibold transition">
                                        Book again
                                    </a>
                                    <a href="{{ route('bookings.show', $booking->id) }}#refund-status"
                                       class="px-3 py-1.5 rounded-lg border border-gray-300 text-xs font-semibold text-gray-700 hover:bg-gray-50 transition">
                                        Refund status
                                    </a>
                                @endif

                                <a href="{{ route('bookings.show', $booking->id) }}#help"
                                   class="px-2 py-1.5 text-xs font-medium text-gray-500 hover:text-indigo-600 hover:underline transition">
                                    Help
                                </a>
                            </div>

                            @if ($canReschedule)
                                <form id="reschedule-box-{{ $booking->id }}"
                                      method="POST"
                                      action="{{ route('bookings.reschedule', $booking->id) }}"
                                      class="hidden mt-2 p-2.5 rounded-lg bg-gray-50 border border-gray-200 flex flex-wrap items-center md:justify-end gap-2">
                                    @csrf
                                    <input type="datetime-local"
                                           name="scheduled_start"
                                           required
                                           min="{{ now()->addMinutes(30)->format('Y-m-d\TH:i') }}"
                                           value="{{ $booking->scheduled_start?->format('Y-m-d\TH:i') }}"
                                           class="rounded-lg border-gray-300 text-xs" />
                                    <button type="submit"
                                            class="px-3 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-semibold transition">
                                        Save slot
                                    </button>
                                </form>
                            @endif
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
