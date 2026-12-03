<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Refer &amp; Earn Credits
            </h2>
            @if (Auth::user()->role !== 'provider')
                <a href="{{ route('bookings.create') }}" class="px-4 py-2 rounded-lg bg-indigo-600 text-white text-xs font-bold uppercase tracking-wider hover:bg-indigo-500 transition">
                    Redeem on a Service &rarr;
                </a>
            @endif
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <!-- Top Cards -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                    <div class="text-xs font-bold uppercase tracking-wider text-gray-500">Available Credit Balance</div>
                    <div class="text-3xl font-extrabold text-indigo-600 font-mono mt-2">
                        {{ $user->credit_balance }} <span class="text-base font-semibold">pts</span>
                    </div>
                    <p class="text-xs text-gray-500 mt-2">1 Credit Point = ₹1 discount on service bookings</p>
                </div>

                <div class="md:col-span-2 bg-white rounded-xl shadow-sm border border-gray-200 p-6 space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h3 class="text-base font-bold text-gray-900">Share Your Referral Link</h3>
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-100 text-emerald-700">
                            Earn {{ $bonusPoints }} pts / signup
                        </span>
                    </div>
                    <p class="text-xs text-gray-600">
                        Share this link with friends. When they register on Hunar, you automatically earn <strong>{{ $bonusPoints }} credit points</strong>.
                        You can redeem up to <strong>{{ $maxCreditPerBooking }} credits</strong> on each service request.
                    </p>

                    <div class="flex flex-wrap gap-2 pt-1">
                        <input id="ref-share-url" type="text" readonly value="{{ $shareUrl }}" class="flex-1 min-w-[220px] rounded-lg border-gray-300 text-xs font-mono bg-gray-50" />
                        <button type="button" id="copy-ref-btn" class="px-4 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-bold uppercase tracking-wider transition">
                            Copy Link
                        </button>
                    </div>
                    <div class="text-xs text-gray-500">
                        Your Referral Code: <strong class="font-mono text-indigo-700">{{ $user->referral_code }}</strong>
                    </div>
                </div>
            </div>

            <!-- Credit History -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                <h3 class="text-sm font-bold uppercase tracking-wider text-gray-500 mb-4">Credit Activity</h3>
                <div class="space-y-3">
                    @forelse ($transactions as $tx)
                        <div class="flex items-center justify-between py-3 border-b border-gray-100 text-sm">
                            <div>
                                <div class="font-semibold text-gray-900">{{ $tx->description }}</div>
                                <div class="text-xs text-gray-500">{{ $tx->created_at?->format('d M Y, h:i A') }}</div>
                            </div>
                            <span class="font-mono font-extrabold {{ $tx->points >= 0 ? 'text-emerald-600' : 'text-rose-600' }}">
                                {{ $tx->points >= 0 ? '+' . $tx->points : $tx->points }} pts
                            </span>
                        </div>
                    @empty
                        <p class="text-xs text-gray-500 italic">No referral credit transactions yet. Share your link to start earning!</p>
                    @endforelse
                </div>

                <div class="mt-4">
                    {{ $transactions->links() }}
                </div>
            </div>
        </div>
    </div>

    <script>
        document.getElementById('copy-ref-btn')?.addEventListener('click', async function () {
            const input = document.getElementById('ref-share-url');
            if (!input) return;
            try {
                await navigator.clipboard.writeText(input.value);
                this.textContent = 'Copied!';
                setTimeout(() => { this.textContent = 'Copy Link'; }, 1800);
            } catch (e) {
                input.select();
                document.execCommand('copy');
            }
        });
    </script>
</x-app-layout>
