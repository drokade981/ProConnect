<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                My Bookings &amp; Notifications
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

            @if ($notifications->isNotEmpty())
                <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-5">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-gray-500 mb-3">Recent Updates</h3>
                    <div class="space-y-2">
                        @foreach ($notifications->take(4) as $note)
                            <a href="{{ route('notifications.open', $note->id) }}" class="block p-3 rounded-lg bg-indigo-50/70 hover:bg-indigo-100/70 border border-indigo-100 text-sm transition">
                                <div class="font-bold text-indigo-950">{{ $note->title }}</div>
                                <div class="text-xs text-gray-600">{{ $note->body }}</div>
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="space-y-4">
                @forelse ($bookings as $booking)
                    @php
                        $shortRef = strtoupper(substr($booking->id, 0, 8));
                        $serviceName = $booking->items->first()?->service?->name ?? 'Hunar Service';
                        $isCod = $booking->payment?->method === 'cash';
                        $isPaid = $booking->payment?->status === 'captured';
                    @endphp
                    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 flex flex-col md:flex-row md:items-center justify-between gap-4">
                        <div class="space-y-1.5">
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="font-mono text-xs font-bold text-gray-500">#{{ $shortRef }}</span>
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase {{ $booking->status === 'completed' ? 'bg-emerald-100 text-emerald-700' : ($booking->status === 'searching' ? 'bg-amber-100 text-amber-800' : 'bg-indigo-100 text-indigo-700') }}">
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
                        </div>
                    </div>
                @empty
                    <div class="bg-white rounded-xl p-12 text-center text-gray-500 border border-gray-200">
                        You have no bookings yet. <a href="{{ route('bookings.create') }}" class="text-indigo-600 font-bold hover:underline">Book your first service &rarr;</a>
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</x-app-layout>
