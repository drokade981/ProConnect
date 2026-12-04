<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Provider Job Requests
            </h2>
            <span class="px-3 py-1 rounded-full text-xs font-bold uppercase {{ $provider->verification === 'approved' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-800' }}">
                KYC: {{ $provider->verification }}
            </span>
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

            <!-- 1. Pending Job Offers -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                <h3 class="text-sm font-bold uppercase tracking-wider text-gray-500 mb-4">
                    Incoming Service Requests ({{ $offeredAssignments->count() }})
                </h3>
                <div class="space-y-4">
                    @forelse ($offeredAssignments as $assign)
                        @php
                            $b = $assign->booking;
                            $shortRef = strtoupper(substr($b->id, 0, 8));
                            $svcName = $b->items->first()?->service?->name ?? 'Service';
                            $isCod = $b->payment?->method === 'cash';
                            $isPaid = $b->payment?->status === 'captured';
                            $shortAddr = collect([
                                \Illuminate\Support\Str::limit($b->address?->line1, 28),
                                $b->address?->city?->name,
                            ])->filter()->implode(', ');
                            $custName = $b->customer?->full_name ?? 'Customer';
                            $custInitials = collect(explode(' ', trim($custName)))->filter()->take(2)->map(fn ($p) => strtoupper(substr($p, 0, 1)))->implode('');
                        @endphp
                        <div class="bg-white rounded-xl shadow-sm border border-gray-200 booking-status-card status-{{ $b->status }} p-5 flex flex-col lg:flex-row lg:items-center justify-between gap-5">
                            <div class="space-y-2.5">
                                <div>
                                    <div class="flex items-center gap-2.5 flex-wrap">
                                        <h4 class="text-lg font-bold text-gray-900">{{ $svcName }}</h4>
                                        <span class="booking-status-chip px-2.5 py-0.5 text-[11px]">
                                            <span class="booking-status-dot"></span>
                                            {{ str_replace('_', ' ', $b->status) }}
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
                                    <div class="flex items-center gap-2">
                                        <svg class="w-4 h-4 text-gray-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                        </svg>
                                        <span class="font-medium text-gray-800">{{ $b->scheduled_start?->format('D, j M · g:i A') }}</span>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <svg class="w-4 h-4 text-gray-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                                        </svg>
                                        <span>{{ $shortAddr }}{{ $b->address?->pincode ? ' (' . $b->address->pincode . ')' : '' }}</span>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <svg class="w-4 h-4 text-gray-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                        </svg>
                                        <span class="inline-flex items-center gap-1.5">
                                            <span class="w-5 h-5 rounded-full bg-indigo-100 text-indigo-700 text-[10px] font-bold inline-flex items-center justify-center">{{ $custInitials }}</span>
                                            <span class="font-semibold text-gray-800">{{ $custName }}</span>
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <div class="text-left lg:text-right space-y-2.5 shrink-0">
                                <div>
                                    <div class="text-xl font-bold text-gray-900 tabular-nums">
                                        ₹{{ number_format((float) $b->total, 2) }}
                                    </div>
                                    <div class="text-[11px] font-medium {{ $isPaid ? 'text-emerald-700' : 'text-amber-700' }} mt-0.5">
                                        {{ $isCod ? 'COD (Collect after service)' : 'Paid online' }}
                                    </div>
                                </div>

                                <div class="flex flex-wrap items-center lg:justify-end gap-2">
                                    <form method="POST" action="{{ route('provider.requests.accept', $assign->id) }}">
                                        @csrf
                                        <button type="submit" class="px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold uppercase transition">
                                            Accept
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('provider.requests.reject', $assign->id) }}">
                                        @csrf
                                        <button type="submit" class="px-3 py-2 rounded-lg bg-gray-200 hover:bg-gray-300 text-gray-700 text-xs font-bold uppercase transition">
                                            Decline
                                        </button>
                                    </form>
                                </div>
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
                        @php
                            $jobRef = strtoupper(substr($job->id, 0, 8));
                            $jobSvc = $job->items->first()?->service?->name ?? 'Service';
                            $jobCod = $job->payment?->method === 'cash';
                            $jobPaid = $job->payment?->status === 'captured';
                            $jobRefunded = $job->payment?->status === 'refunded';
                            $jobAddr = collect([
                                \Illuminate\Support\Str::limit($job->address?->line1, 28),
                                $job->address?->city?->name,
                            ])->filter()->implode(', ');
                            $jobCustName = $job->customer?->full_name ?? 'Customer';
                            $jobCustInitials = collect(explode(' ', trim($jobCustName)))->filter()->take(2)->map(fn ($p) => strtoupper(substr($p, 0, 1)))->implode('');
                        @endphp
                        <div class="bg-white rounded-xl shadow-sm border border-gray-200 booking-status-card status-{{ $job->status }} p-5 flex flex-col lg:flex-row lg:items-center justify-between gap-5">
                            <div class="space-y-2.5">
                                <div>
                                    <div class="flex items-center gap-2.5 flex-wrap">
                                        <h4 class="text-lg font-bold text-gray-900">{{ $jobSvc }}</h4>
                                        <span class="booking-status-chip px-2.5 py-0.5 text-[11px]">
                                            <span class="booking-status-dot"></span>
                                            {{ str_replace('_', ' ', $job->status) }}
                                        </span>
                                    </div>

                                    <div class="flex items-center gap-1.5 text-xs text-gray-400 font-mono mt-0.5">
                                        <span>#{{ $jobRef }}</span>
                                        <button type="button"
                                                class="js-copy-booking-id inline-flex items-center gap-1 text-gray-400 hover:text-gray-600 transition"
                                                data-copy-text="#{{ $jobRef }}"
                                                title="Copy booking ID">
                                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z" />
                                            </svg>
                                            <span class="js-copy-label font-sans text-[11px]"></span>
                                        </button>
                                    </div>
                                </div>

                                <div class="space-y-1.5 text-xs text-gray-600">
                                    <div class="flex items-center gap-2">
                                        <svg class="w-4 h-4 text-gray-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                        </svg>
                                        <span class="font-medium text-gray-800">{{ $job->scheduled_start?->format('D, j M · g:i A') }}</span>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <svg class="w-4 h-4 text-gray-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                                        </svg>
                                        <span>{{ $jobAddr }}</span>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <svg class="w-4 h-4 text-gray-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                        </svg>
                                        <span class="inline-flex items-center gap-1.5">
                                            <span class="w-5 h-5 rounded-full bg-indigo-100 text-indigo-700 text-[10px] font-bold inline-flex items-center justify-center">{{ $jobCustInitials }}</span>
                                            <span class="font-semibold text-gray-800">{{ $jobCustName }}</span>
                                            @if ($job->customer?->phone)
                                                <span class="text-gray-500">({{ $job->customer->phone }})</span>
                                            @endif
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <div class="text-left lg:text-right space-y-2.5 shrink-0">
                                <div>
                                    <div class="text-xl font-bold text-gray-900 tabular-nums">
                                        ₹{{ number_format((float) $job->total, 2) }}
                                    </div>
                                    @if ($jobRefunded)
                                        <div class="text-[11px] font-medium text-emerald-700 mt-0.5">Refunded to customer</div>
                                    @elseif ($job->status === 'cancelled' && $jobCod)
                                        <div class="text-[11px] text-gray-500 mt-0.5">COD cancelled</div>
                                    @else
                                        <div class="text-[11px] font-medium {{ $jobPaid ? 'text-emerald-700' : 'text-amber-700' }} mt-0.5">
                                            {{ $jobCod ? ($jobPaid ? 'COD collected' : 'COD pending') : 'Paid online' }}
                                        </div>
                                    @endif
                                </div>

                                <div class="flex flex-wrap items-center lg:justify-end gap-2">
                                    <a href="{{ route('bookings.show', $job->id) }}"
                                       class="px-3 py-1.5 rounded-lg border border-gray-300 text-xs font-semibold text-gray-700 hover:bg-gray-50 transition">
                                        View Details
                                    </a>
                                    @if ($job->status === 'accepted')
                                        <form method="POST" action="{{ route('provider.bookings.start', $job->id) }}">
                                            @csrf
                                            <button type="submit" class="px-4 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-bold uppercase transition">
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
                                            <button type="submit" class="px-4 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold uppercase transition">
                                                Complete Job
                                            </button>
                                        </form>
                                    @endif
                                </div>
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
