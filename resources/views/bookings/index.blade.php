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
            @if (session('success'))
                <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-semibold">
                    {{ session('success') }}
                </div>
            @endif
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
                        $canCancel = in_array($booking->status, ['created', 'searching', 'assigned', 'accepted'], true);
                        $statusBadgeClass = match ($booking->status) {
                            'completed' => 'bg-emerald-100 text-emerald-700',
                            'searching' => 'bg-amber-100 text-amber-800',
                            'cancelled', 'failed' => 'bg-rose-100 text-rose-700',
                            default => 'bg-indigo-100 text-indigo-700',
                        };
                    @endphp
                    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 flex flex-col md:flex-row md:items-center justify-between gap-4">
                        <div class="space-y-1.5">
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="font-mono text-xs font-bold text-gray-500">#{{ $shortRef }}</span>
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase {{ $statusBadgeClass }}">
                                    {{ str_replace('_', ' ', $booking->status) }}
                                </span>
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase {{ $isPaid ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-amber-50 text-amber-700 border border-amber-200' }}">
                                    {{ $isCod ? ($isPaid ? 'COD Paid' : 'COD Pending') : 'Paid Online' }}
                                </span>
                            </div>

                            <h3 class="text-lg font-bold text-gray-900">{{ $serviceName }}</h3>
                            <p class="text-xs text-gray-600">
                                Scheduled: <strong>{{ $booking->scheduled_start?->format('d M Y, h:i A') }}</strong> &middot;
                                Address: {{ $booking->address?->line1 }}, {{ $booking->address?->city?->name }}
                            </p>
                            <p class="text-xs text-gray-600">
                                Professional:
                                @if ($booking->provider)
                                    <strong class="text-indigo-700">{{ $booking->provider->display_name }}</strong>
                                    ({{ $booking->provider->user?->phone }})
                                @else
                                    <span class="text-amber-700 font-semibold">Searching nearby verified professionals...</span>
                                @endif
                            </p>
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
</x-app-layout>
