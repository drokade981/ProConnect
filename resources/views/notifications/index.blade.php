<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Notifications
                @if ($unreadCount > 0)
                    <span class="ms-2 px-2.5 py-0.5 rounded-full text-xs font-bold bg-rose-500 text-white">
                        {{ $unreadCount }} unread
                    </span>
                @endif
            </h2>

            <div class="flex items-center gap-3">
                @if ($unreadCount > 0)
                    <form method="POST" action="{{ route('notifications.read-all') }}">
                        @csrf
                        <button type="submit" class="px-4 py-2 rounded-lg bg-indigo-600 text-white text-xs font-bold uppercase tracking-wider hover:bg-indigo-500 transition">
                            Mark All Read
                        </button>
                    </form>
                @endif

                @if (Auth::user()->role === 'provider')
                    <a href="{{ route('provider.requests') }}" class="text-sm font-semibold text-indigo-600 hover:underline">
                        Job Requests &rarr;
                    </a>
                @else
                    <a href="{{ route('bookings.my') }}" class="text-sm font-semibold text-indigo-600 hover:underline">
                        My Bookings &rarr;
                    </a>
                @endif
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if (session('success'))
                <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-semibold">
                    {{ session('success') }}
                </div>
            @endif

            <div class="space-y-4">
                @forelse ($notifications as $note)
                    @php
                        $type = $note->data['type'] ?? 'update';
                        $badgeClass = match($type) {
                            'booking_completed' => 'bg-emerald-100 text-emerald-700',
                            'booking_offer_cancelled' => 'bg-rose-100 text-rose-700',
                            'booking_offer', 'booking_created' => 'bg-amber-100 text-amber-800',
                            default => 'bg-indigo-100 text-indigo-700',
                        };
                    @endphp
                    <a href="{{ route('notifications.open', $note->id) }}" class="block bg-white rounded-xl shadow-sm border border-gray-200 p-6 hover:border-indigo-400 transition {{ $note->read_at ? 'opacity-80' : 'ring-1 ring-indigo-200' }}">
                        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                            <div class="space-y-1.5">
                                <div class="flex items-center gap-2 flex-wrap">
                                    @if (! $note->read_at)
                                        <span class="w-2.5 h-2.5 rounded-full bg-indigo-600 shrink-0"></span>
                                    @endif
                                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase {{ $badgeClass }}">
                                        {{ str_replace('_', ' ', $type) }}
                                    </span>
                                    <span class="text-xs text-gray-500 font-mono">
                                        {{ $note->created_at?->format('d M Y, h:i A') }}
                                    </span>
                                </div>

                                <h3 class="text-lg font-bold text-gray-900">{{ $note->title }}</h3>
                                <p class="text-xs text-gray-600">{{ $note->body }}</p>
                            </div>

                            <div class="text-left md:text-right shrink-0">
                                <span class="inline-flex items-center px-3 py-1.5 rounded-lg bg-indigo-50 text-indigo-700 text-xs font-bold uppercase tracking-wider">
                                    View Booking &rarr;
                                </span>
                            </div>
                        </div>
                    </a>
                @empty
                    <div class="bg-white rounded-xl p-12 text-center text-gray-500 border border-gray-200">
                        You have no notifications yet.
                    </div>
                @endforelse
            </div>

            <div>
                {{ $notifications->links() }}
            </div>
        </div>
    </div>
</x-app-layout>
