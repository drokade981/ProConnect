<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Provider Job Requests &amp; Notifications
            </h2>
            <span class="px-3 py-1 rounded-full text-xs font-bold uppercase {{ $provider->verification === 'approved' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-800' }}">
                KYC: {{ $provider->verification }}
            </span>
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

            <!-- 1. Notifications Feed -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                <h3 class="text-sm font-bold uppercase tracking-wider text-gray-500 mb-3">
                    Notifications ({{ $notifications->count() }})
                </h3>
                <div class="space-y-2 max-h-56 overflow-y-auto">
                    @forelse ($notifications as $note)
                        <a href="{{ route('notifications.open', $note->id) }}" class="block p-3 rounded-lg border {{ ($note->data['type'] ?? '') === 'booking_offer_cancelled' ? 'bg-gray-50 hover:bg-gray-100 border-gray-200 text-gray-600' : 'bg-amber-50/70 hover:bg-amber-100/70 border-amber-200 text-gray-900' }} text-sm transition">
                            <div class="font-bold">{{ $note->title }}</div>
                            <div class="text-xs">{{ $note->body }}</div>
                        </a>
                    @empty
                        <p class="text-xs text-gray-500 italic">No notifications yet.</p>
                    @endforelse
                </div>
            </div>

            <!-- 2. Pending Job Offers -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                <h3 class="text-sm font-bold uppercase tracking-wider text-gray-500 mb-4">
                    Incoming Service Requests ({{ $offeredAssignments->count() }})
                </h3>
                <div class="space-y-4">
                    @forelse ($offeredAssignments as $assign)
                        @php
                            $b = $assign->booking;
                            $svcName = $b->items->first()?->service?->name ?? 'Service';
                        @endphp
                        <div class="p-4 rounded-xl border border-indigo-200 bg-indigo-50/40 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                            <div class="space-y-1">
                                <div class="text-xs font-mono text-indigo-700 font-bold">
                                    #{{ strtoupper(substr($b->id, 0, 8)) }} &middot;
                                    {{ $b->payment?->method === 'cash' ? 'COD (Collect after service)' : 'Paid Online' }}
                                </div>
                                <h4 class="font-bold text-gray-900 text-base">{{ $svcName }}</h4>
                                <p class="text-xs text-gray-600">
                                    Customer: {{ $b->customer?->full_name }} &middot;
                                    City: {{ $b->address?->city?->name }} ({{ $b->address?->pincode }}) &middot;
                                    Slot: {{ $b->scheduled_start?->format('d M, h:i A') }}
                                </p>
                            </div>
                            <div class="flex items-center gap-3 shrink-0">
                                <span class="text-lg font-extrabold font-mono text-emerald-700">₹{{ number_format((float) $b->total, 2) }}</span>
                                <form method="POST" action="{{ route('provider.requests.accept', $assign->id) }}">
                                    @csrf
                                    <button type="submit" class="px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold uppercase">
                                        Accept
                                    </button>
                                </form>
                                <form method="POST" action="{{ route('provider.requests.reject', $assign->id) }}">
                                    @csrf
                                    <button type="submit" class="px-3 py-2 rounded-lg bg-gray-200 hover:bg-gray-300 text-gray-700 text-xs font-bold uppercase">
                                        Decline
                                    </button>
                                </form>
                            </div>
                        </div>
                    @empty
                        <p class="text-xs text-gray-500 italic">No open job offers right now.</p>
                    @endforelse
                </div>
            </div>

            <!-- 3. Active & Completed Jobs -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                <h3 class="text-sm font-bold uppercase tracking-wider text-gray-500 mb-4">
                    My Accepted &amp; Completed Jobs ({{ $myBookings->count() }})
                </h3>
                <div class="space-y-4">
                    @forelse ($myBookings as $job)
                        <div class="p-4 rounded-xl border border-gray-200 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                            <div class="space-y-1">
                                <div class="flex items-center gap-2">
                                    <span class="font-mono text-xs font-bold text-gray-500">#{{ strtoupper(substr($job->id, 0, 8)) }}</span>
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase bg-indigo-100 text-indigo-700">{{ $job->status }}</span>
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $job->payment?->status === 'captured' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-800' }}">
                                        {{ $job->payment?->method === 'cash' ? ($job->payment?->status === 'captured' ? 'COD Collected' : 'COD Pending') : 'Paid Online' }}
                                    </span>
                                </div>
                                <h4 class="font-bold text-gray-900">{{ $job->items->first()?->service?->name ?? 'Service' }}</h4>
                                <p class="text-xs text-gray-600">
                                    {{ $job->customer?->full_name }} ({{ $job->customer?->phone }}) &middot; {{ $job->address?->line1 }}
                                </p>
                            </div>

                            <div class="flex flex-wrap items-center gap-2">
                                @if ($job->status === 'accepted')
                                    <form method="POST" action="{{ route('provider.bookings.start', $job->id) }}">
                                        @csrf
                                        <button type="submit" class="px-4 py-2 rounded-lg bg-indigo-600 text-white text-xs font-bold uppercase">
                                            Start Job
                                        </button>
                                    </form>
                                @endif

                                @if (in_array($job->status, ['accepted', 'in_progress'], true))
                                    <form method="POST" action="{{ route('provider.bookings.complete', $job->id) }}" class="flex flex-wrap items-center gap-2">
                                        @csrf
                                        <input type="text" name="completion_otp" maxlength="4" required placeholder="4-digit OTP" class="w-28 rounded-lg border-gray-300 text-xs font-mono" />
                                        @if ($job->payment?->method === 'cash' && $job->payment?->status === 'pending')
                                            <label class="inline-flex items-center gap-1 text-xs font-semibold text-gray-700">
                                                <input type="checkbox" name="cod_collected" value="1" required class="rounded text-emerald-600" />
                                                COD ₹{{ number_format((float) $job->total, 0) }} Collected
                                            </label>
                                        @endif
                                        <button type="submit" class="px-4 py-2 rounded-lg bg-emerald-600 text-white text-xs font-bold uppercase">
                                            Complete Job
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    @empty
                        <p class="text-xs text-gray-500 italic">No accepted jobs yet.</p>
                    @endforelse
                </div>
            </div>

            <!-- 4. Auto-Cancelled / Closed Offers -->
            @if ($pastAssignments->isNotEmpty())
                <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                    <h3 class="text-sm font-bold uppercase tracking-wider text-gray-500 mb-3">
                        Closed / Auto-Cancelled Offers
                    </h3>
                    <div class="space-y-2 text-xs text-gray-600">
                        @foreach ($pastAssignments as $past)
                            <div class="flex justify-between py-2 border-b border-gray-100">
                                <span>#{{ strtoupper(substr($past->booking_id, 0, 8)) }} &middot; {{ $past->booking?->items->first()?->service?->name }}</span>
                                <span class="uppercase font-bold text-rose-600">{{ $past->status }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
