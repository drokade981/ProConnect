@extends('layouts.admin', ['title' => 'User Details: ' . $user->full_name])

@section('header_title', 'User & Account Audit')

@section('header_actions')
    <a href="{{ route('admin.users.index') }}" class="px-4 py-2 rounded-xl text-xs font-semibold bg-slate-800 text-slate-300 hover:text-white transition">
        &larr; Back to Users
    </a>
@endsection

@section('content')
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- LEFT: Profile & Security Controls -->
        <div class="space-y-6">
            <div class="rounded-2xl bg-slate-900/80 backdrop-blur-xl border border-slate-800/80 p-6 space-y-5">
                <div class="flex items-center gap-4">
                    <div class="w-16 h-16 rounded-2xl bg-gradient-to-tr from-violet-600 via-fuchsia-600 to-pink-500 p-0.5 shadow-lg shadow-fuchsia-600/30">
                        <div class="w-full h-full bg-slate-950 rounded-[14px] flex items-center justify-center font-bold text-2xl text-white">
                            {{ strtoupper(substr($user->full_name, 0, 1)) }}
                        </div>
                    </div>
                    <div>
                        <h3 class="text-xl font-bold text-white">{{ $user->full_name }}</h3>
                        <p class="text-xs text-slate-400 font-mono">{{ $user->phone }}</p>
                        <p class="text-xs text-slate-400">{{ $user->email ?? 'No Email' }}</p>
                    </div>
                </div>

                <div class="p-4 rounded-xl bg-slate-950/70 border border-slate-800 space-y-2.5 text-xs">
                    <div class="flex justify-between">
                        <span class="text-slate-400">Account Status</span>
                        <span class="font-bold uppercase {{ $user->status === 'active' ? 'text-emerald-400' : 'text-rose-400' }}">
                            {{ $user->status === 'active' ? 'Active' : 'Blocked / Suspended' }}
                        </span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-400">Role</span>
                        <span class="font-bold uppercase text-fuchsia-400">{{ $user->role }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-400">Phone Verified</span>
                        <span class="text-white">{{ $user->phone_verified_at ? $user->phone_verified_at->format('d M Y') : 'Not Verified' }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-400">Referral Code</span>
                        <span class="font-mono text-amber-400">{{ $user->referral_code ?? '—' }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-400">Joined</span>
                        <span class="text-slate-300">{{ $user->created_at?->format('d M Y, H:i') }}</span>
                    </div>
                </div>

                @if ($user->id !== Auth::id())
                    <!-- Block / Unblock Action -->
                    <form method="POST" action="{{ route('admin.users.toggle-block', $user->id) }}">
                        @csrf
                        <button type="submit" class="w-full py-2.5 rounded-xl text-xs font-bold uppercase tracking-wider text-white shadow-lg transition {{ $user->status === 'active' ? 'bg-gradient-to-r from-rose-600 to-red-600 shadow-rose-600/30 hover:opacity-90' : 'bg-gradient-to-r from-emerald-600 to-teal-500 shadow-emerald-600/30 hover:opacity-90' }}">
                            {{ $user->status === 'active' ? 'Block Account & Disable Requests' : 'Unblock & Reactivate Account' }}
                        </button>
                    </form>

                    <!-- Role Update -->
                    <form method="POST" action="{{ route('admin.users.update-role', $user->id) }}" class="pt-3 border-t border-slate-800 space-y-2">
                        @csrf
                        <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-400">Change Role</label>
                        <div class="flex gap-2">
                            <select name="role" class="flex-1 px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-xs text-white outline-none">
                                @foreach (['customer', 'provider', 'support', 'admin'] as $r)
                                    <option value="{{ $r }}" @selected($user->role === $r)>{{ ucfirst($r) }}</option>
                                @endforeach
                            </select>
                            <button type="submit" class="px-4 py-2 rounded-xl text-xs font-bold uppercase bg-gradient-to-r from-violet-600 to-fuchsia-600 text-white">
                                Update
                            </button>
                        </div>
                    </form>

                    <!-- Soft Delete -->
                    <form method="POST" action="{{ route('admin.users.destroy', $user->id) }}" onsubmit="return confirm('Delete this user account?')" class="pt-2">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="w-full py-2 rounded-xl text-xs font-bold uppercase tracking-wider bg-slate-800 hover:bg-rose-900/60 text-rose-400 border border-rose-500/20 transition">
                            Delete Account
                        </button>
                    </form>
                @endif
            </div>
        </div>

        <!-- RIGHT: Provider Info, Addresses, Bookings & Tickets -->
        <div class="lg:col-span-2 space-y-6">
            @if ($user->provider)
                <div class="rounded-2xl bg-slate-900/80 backdrop-blur-xl border border-slate-800/80 p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div>
                        <span class="text-[10px] font-bold uppercase tracking-wider px-2.5 py-0.5 rounded-full bg-amber-500/20 text-amber-300 border border-amber-500/30">
                            Service Provider Profile
                        </span>
                        <h4 class="text-lg font-bold text-white mt-2">{{ $user->provider->display_name }}</h4>
                        <p class="text-xs text-slate-400">
                            KYC: <strong class="uppercase text-white">{{ $user->provider->verification }}</strong> &middot;
                            Online: <strong class="text-white">{{ $user->provider->is_online ? 'Yes' : 'No' }}</strong> &middot;
                            Jobs Completed: <strong class="text-white">{{ $user->provider->jobs_completed }}</strong>
                        </p>
                    </div>
                    <a href="{{ route('admin.providers.show', $user->provider->user_id) }}" class="px-4 py-2.5 rounded-xl text-xs font-bold uppercase tracking-wider bg-gradient-to-r from-violet-600 via-fuchsia-600 to-pink-600 text-white shadow-lg">
                        Open KYC Audit &rarr;
                    </a>
                </div>
            @endif

            <!-- Saved Addresses -->
            <div class="rounded-2xl bg-slate-900/80 backdrop-blur-xl border border-slate-800/80 p-6">
                <h4 class="text-sm font-bold uppercase tracking-wider text-white mb-4">Saved Addresses ({{ $user->addresses->count() }})</h4>
                <div class="space-y-3 text-xs">
                    @forelse ($user->addresses as $addr)
                        <div class="p-3.5 rounded-xl bg-slate-950/70 border border-slate-800 flex justify-between items-center">
                            <div>
                                <span class="font-bold text-white">{{ $addr->label ?? 'Address' }}</span>
                                <p class="text-slate-400 mt-0.5">{{ $addr->line1 }} {{ $addr->line2 }} &middot; {{ $addr->city?->name }} ({{ $addr->pincode }})</p>
                            </div>
                            @if ($addr->is_default)
                                <span class="px-2 py-0.5 rounded bg-cyan-500/20 text-cyan-300 text-[10px] font-bold uppercase">Default</span>
                            @endif
                        </div>
                    @empty
                        <p class="text-slate-500 italic">No addresses recorded.</p>
                    @endforelse
                </div>
            </div>

            <!-- Recent Bookings -->
            <div class="rounded-2xl bg-slate-900/80 backdrop-blur-xl border border-slate-800/80 p-6">
                <h4 class="text-sm font-bold uppercase tracking-wider text-white mb-4">Recent Bookings ({{ $user->bookings->count() }})</h4>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="text-slate-400 uppercase border-b border-slate-800">
                            <tr>
                                <th class="py-2">Ref</th>
                                <th class="py-2">Provider</th>
                                <th class="py-2">Status</th>
                                <th class="py-2 text-right">Total</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-800/60">
                            @forelse ($user->bookings as $b)
                                <tr>
                                    <td class="py-2.5 font-mono text-white">#{{ substr($b->id, 0, 8) }}</td>
                                    <td class="py-2.5 text-slate-300">{{ $b->provider?->display_name ?? 'Unassigned' }}</td>
                                    <td class="py-2.5 uppercase font-bold text-cyan-400">{{ $b->status }}</td>
                                    <td class="py-2.5 text-right font-mono text-white">₹{{ number_format($b->total, 2) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="py-4 text-slate-500 italic">No bookings yet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection

