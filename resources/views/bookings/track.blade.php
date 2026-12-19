<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Help, Disputes &amp; Live Tracking
            </h2>
            <a href="{{ route('bookings.my') }}" class="text-sm font-semibold text-indigo-600 hover:underline">
                All My Bookings &rarr;
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <x-flash-toast />
            @php
                $trackerStages = [
                    ['key' => 'placed', 'label' => 'Request Placed'],
                    ['key' => 'searching', 'label' => 'Finding Pro'],
                    ['key' => 'accepted', 'label' => 'Pro Assigned'],
                    ['key' => 'in_progress', 'label' => 'In Progress'],
                    ['key' => 'completed', 'label' => 'Completed'],
                ];
                $disputeStages = [
                    ['label' => 'Submitted'],
                    ['label' => 'In Review'],
                    ['label' => 'Resolved'],
                    ['label' => 'Closed'],
                ];
            @endphp

            <!-- Filed Disputes & Support Requests -->
            <div class="space-y-4">
                <h3 class="text-xs font-bold uppercase tracking-wider text-gray-500">
                    My Disputes &amp; Help Requests ({{ $disputes->count() }})
                </h3>
                @forelse ($disputes as $ticket)
                    @php
                        $ticketRef = strtoupper(substr($ticket->id, 0, 8));
                        $bookingRef = $ticket->booking ? strtoupper(substr($ticket->booking->id, 0, 8)) : null;
                        $svcName = $ticket->booking?->items->first()?->service?->name ?? 'Service Booking';
                        $disputeStageIdx = match ($ticket->status) {
                            'open' => 0,
                            'in_progress' => 1,
                            'resolved' => 2,
                            'closed' => 3,
                            default => 0,
                        };
                        $cardStatusClass = match ($ticket->status) {
                            'resolved', 'closed' => 'status-completed',
                            'in_progress' => 'status-in_progress',
                            default => 'status-searching',
                        };
                    @endphp
                    <div class="bg-white rounded-xl shadow-sm border border-gray-200 booking-status-card {{ $cardStatusClass }} p-6 space-y-4">
                        <div class="flex flex-wrap items-start justify-between gap-4">
                            <div class="space-y-1">
                                <div class="flex items-center gap-2.5 flex-wrap">
                                    <h4 class="text-lg font-bold text-gray-900">{{ $svcName }}</h4>
                                    <span class="booking-status-chip px-2.5 py-0.5 text-[11px]">
                                        <span class="booking-status-dot"></span>
                                        {{ match ($ticket->status) {
                                            'open' => 'Submitted',
                                            'in_progress' => 'In Review',
                                            'resolved' => 'Resolved',
                                            'closed' => 'Closed',
                                            default => str_replace('_', ' ', $ticket->status),
                                        } }}
                                    </span>
                                    <span class="px-2 py-0.5 rounded-md bg-gray-100 text-gray-600 text-[11px] font-semibold uppercase">
                                        {{ str_replace('_', ' ', $ticket->category) }}
                                    </span>
                                </div>
                                <div class="text-xs text-gray-400 font-mono">
                                    Ticket #{{ $ticketRef }}
                                    @if ($bookingRef)
                                        &middot; Booking #{{ $bookingRef }}
                                    @endif
                                </div>
                                <p class="text-sm text-gray-700 pt-1">{{ $ticket->description }}</p>
                                <p class="text-xs text-gray-500">
                                    Filed on {{ $ticket->created_at?->format('D, j M · g:i A') }}
                                    @if ($ticket->assignedToUser)
                                        &middot; Assigned to: <strong>{{ $ticket->assignedToUser->full_name }}</strong>
                                    @endif
                                    @if ($ticket->resolved_at)
                                        &middot; Resolved: {{ $ticket->resolved_at->format('D, j M · g:i A') }}
                                    @endif
                                </p>
                            </div>
                            <div class="flex flex-wrap items-center gap-2 shrink-0">
                                @if (in_array($ticket->status, ['resolved', 'closed'], true))
                                    <button type="button"
                                            onclick="document.getElementById('reopen-form-{{ $ticket->id }}').classList.toggle('hidden')"
                                            class="px-3 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-semibold transition">
                                        Reopen Ticket
                                    </button>
                                @endif
                                @if ($ticket->booking_id)
                                    <a href="{{ route('bookings.show', $ticket->booking_id) }}"
                                       class="px-3 py-1.5 rounded-lg border border-gray-300 text-xs font-semibold text-gray-700 hover:bg-gray-50 transition">
                                        View Booking
                                    </a>
                                @endif
                            </div>
                        </div>

                        @if ($ticket->messages->isNotEmpty())
                            <div class="rounded-lg bg-gray-50 border border-gray-200 p-3.5 space-y-2">
                                <div class="text-[11px] font-bold uppercase tracking-wider text-gray-400">Ticket Updates &amp; Messages</div>
                                @foreach ($ticket->messages as $msg)
                                    <div class="text-xs flex flex-col sm:flex-row sm:items-baseline sm:justify-between gap-1 border-b border-gray-200/70 last:border-0 pb-1.5 last:pb-0">
                                        <div>
                                            <span class="font-bold {{ $msg->sender_role === 'customer' ? 'text-amber-700' : 'text-emerald-700' }}">
                                                {{ $msg->sender_role === 'customer' ? 'You' : 'Support Team' }}
                                                ({{ ucfirst(str_replace('_', ' ', $msg->action)) }}):
                                            </span>
                                            <span class="text-gray-700">{{ $msg->message }}</span>
                                        </div>
                                        <span class="text-[11px] text-gray-400 shrink-0">{{ $msg->created_at?->format('D, j M · g:i A') }}</span>
                                    </div>
                                @endforeach
                            </div>
                        @endif

                        @if (in_array($ticket->status, ['resolved', 'closed'], true))
                            <form id="reopen-form-{{ $ticket->id }}"
                                  method="POST"
                                  action="{{ route('tickets.reopen', $ticket->id) }}"
                                  class="hidden pt-2 flex flex-col sm:flex-row gap-2">
                                @csrf
                                <input type="text"
                                       name="message"
                                       required
                                       minlength="3"
                                       placeholder="Explain why you are reopening this ticket..."
                                       class="flex-1 rounded-lg border-gray-300 text-xs focus:border-indigo-500 focus:ring-indigo-500" />
                                <button type="submit"
                                        class="px-4 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-semibold transition shrink-0">
                                    Submit &amp; Reopen
                                </button>
                            </form>
                        @endif

                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                            @foreach ($disputeStages as $idx => $dStage)
                                @php
                                    $dDone = $idx < $disputeStageIdx || (in_array($ticket->status, ['resolved', 'closed'], true) && $idx <= $disputeStageIdx);
                                    $dActive = $idx === $disputeStageIdx && ! in_array($ticket->status, ['resolved', 'closed'], true);
                                @endphp
                                <div class="flex items-center gap-2">
                                    <span class="w-5 h-5 rounded-full flex items-center justify-center text-[11px] font-bold shrink-0 {{ $dDone ? 'bg-emerald-600 text-white' : ($dActive ? 'bg-indigo-600 text-white ring-4 ring-indigo-100' : 'bg-gray-200 text-gray-500') }}">
                                        @if ($dDone)
                                            &#10003;
                                        @else
                                            {{ $idx + 1 }}
                                        @endif
                                    </span>
                                    <span class="text-xs font-semibold {{ $dDone ? 'text-emerald-700' : ($dActive ? 'text-indigo-700' : 'text-gray-400') }}">
                                        {{ $dStage['label'] }}
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @empty
                    <div class="bg-white rounded-xl p-6 text-center border border-gray-200 text-xs text-gray-500">
                        You have not filed any disputes or help requests yet. You can raise one from any booking's <strong>Help</strong> link.
                    </div>
                @endforelse
            </div>

            <h3 class="text-xs font-bold uppercase tracking-wider text-gray-500 pt-2">
                Active Service Requests ({{ $activeBookings->count() }})
            </h3>

            @forelse ($activeBookings as $booking)
                @php
                    $shortRef = strtoupper(substr($booking->id, 0, 8));
                    $serviceName = $booking->items->first()?->service?->name ?? 'Hunar Service';
                    $currentStageIndex = match ($booking->status) {
                        'created', 'searching' => 1,
                        'assigned', 'accepted', 'en_route' => 2,
                        'in_progress' => 3,
                        'completed' => 4,
                        default => -1,
                    };
                @endphp
                <div class="bg-white rounded-xl shadow-sm border border-gray-200 booking-status-card status-{{ $booking->status }} p-6 space-y-5 js-live-tracker"
                     data-track-url="{{ route('bookings.track', $booking->id) }}"
                     data-current-status="{{ $booking->status }}">
                    <div class="flex flex-wrap items-start justify-between gap-4">
                        <div>
                            <div class="flex items-center gap-2.5 flex-wrap">
                                <h3 class="text-lg font-bold text-gray-900">{{ $serviceName }}</h3>
                                <span class="booking-status-chip px-2.5 py-0.5 text-[11px]">
                                    <span class="booking-status-dot"></span>
                                    {{ str_replace('_', ' ', $booking->status) }}
                                </span>
                                <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full bg-indigo-50 text-indigo-700 text-[11px] font-semibold">
                                    <span class="w-1.5 h-1.5 rounded-full bg-indigo-600 animate-pulse"></span>
                                    Live
                                </span>
                            </div>
                            <div class="text-xs text-gray-400 font-mono mt-0.5">#{{ $shortRef }}</div>
                            <p class="text-xs text-gray-600 mt-1.5">
                                @if ($booking->status === 'searching')
                                    Notified {{ $booking->assignments->count() }} nearby verified professional(s). Waiting for acceptance.
                                @elseif (in_array($booking->status, ['assigned', 'accepted', 'en_route'], true))
                                    <strong>{{ $booking->provider?->display_name ?? 'A professional' }}</strong> accepted your request.
                                    @if ($booking->provider?->user?->phone)
                                        ({{ $booking->provider->user->phone }})
                                    @endif
                                @elseif ($booking->status === 'in_progress')
                                    Service is currently in progress. Completion OTP: <strong class="font-mono">{{ $booking->completion_otp }}</strong>
                                @endif
                            </p>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <a href="{{ route('bookings.show', $booking->id) }}"
                               class="px-3 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-semibold transition">
                                View Details
                            </a>
                            @if ($booking->provider?->user?->phone)
                                <a href="tel:{{ $booking->provider->user->phone }}"
                                   class="px-3 py-1.5 rounded-lg border border-gray-300 text-xs font-semibold text-gray-700 hover:bg-gray-50 transition">
                                    Call
                                </a>
                            @endif
                            <button type="button"
                                    onclick="window.location.reload()"
                                    class="px-3 py-1.5 rounded-lg border border-gray-300 text-xs font-semibold text-gray-700 hover:bg-gray-50 transition">
                                Refresh
                            </button>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-5 gap-3">
                        @foreach ($trackerStages as $idx => $stage)
                            @php
                                $done = $idx < $currentStageIndex;
                                $active = $idx === $currentStageIndex;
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
                </div>
            @empty
                <div class="bg-white rounded-xl p-12 text-center border border-gray-200 space-y-3">
                    <p class="text-gray-600 font-medium">You have no active service requests to track right now.</p>
                    <div class="flex justify-center gap-3 pt-1">
                        <a href="{{ route('bookings.create') }}" class="px-4 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-semibold transition">
                            Book a Service
                        </a>
                        <a href="{{ route('bookings.my') }}" class="px-4 py-2 rounded-lg border border-gray-300 text-gray-700 hover:bg-gray-50 text-xs font-semibold transition">
                            View Past Bookings
                        </a>
                    </div>
                </div>
            @endforelse
        </div>
    </div>

    <script>
        (function () {
            const trackers = document.querySelectorAll('.js-live-tracker');
            if (!trackers.length) return;

            setInterval(async () => {
                for (const el of trackers) {
                    const url = el.getAttribute('data-track-url');
                    const initial = el.getAttribute('data-current-status');
                    if (!url) continue;
                    try {
                        const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
                        const data = await res.json();
                        if (data && data.status && data.status !== initial) {
                            window.location.reload();
                            return;
                        }
                    } catch (e) {}
                }
            }, 10000);
        })();
    </script>
</x-app-layout>
