@extends('layouts.admin', ['title' => 'User & Account Management'])

@section('header_title', 'Users & Account Directory')

@section('header_actions')
    <a href="{{ route('admin.dashboard') }}" class="px-4 py-2 rounded-xl text-xs font-semibold bg-slate-800 text-slate-300 hover:text-white transition">
        &larr; Back to Dashboard
    </a>
@endsection

@section('content')
    <!-- ROLE & STATUS FILTER PILLS + SEARCH -->
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 pb-2">
        <div class="flex flex-wrap items-center gap-2">
            @php
                $roleFilters = [
                    'all' => ['label' => 'All Users', 'count' => $counts['all']],
                    'customer' => ['label' => 'Customers', 'count' => $counts['customer']],
                    'provider' => ['label' => 'Providers', 'count' => $counts['provider']],
                ];
            @endphp

            @foreach ($roleFilters as $key => $item)
                <a href="{{ route('admin.users.index', ['role' => $key, 'status' => $status, 'search' => $search]) }}"
                   class="px-4 py-2 rounded-xl text-xs font-bold uppercase tracking-wider transition-all duration-200 flex items-center gap-2 {{ $role === $key && $status !== 'suspended' ? 'bg-gradient-to-r from-violet-600 via-fuchsia-600 to-pink-600 text-white shadow-lg shadow-fuchsia-600/30' : 'bg-slate-900/90 text-slate-400 hover:text-white border border-slate-800' }}">
                    <span>{{ $item['label'] }}</span>
                    <span class="px-1.5 py-0.5 rounded-full text-[10px] {{ $role === $key && $status !== 'suspended' ? 'bg-white/20 text-white' : 'bg-slate-800 text-slate-400' }}">
                        {{ $item['count'] }}
                    </span>
                </a>
            @endforeach

            <a href="{{ route('admin.users.index', ['status' => $status === 'suspended' ? 'all' : 'suspended', 'role' => $role, 'search' => $search]) }}"
               class="px-4 py-2 rounded-xl text-xs font-bold uppercase tracking-wider transition-all duration-200 flex items-center gap-2 {{ $status === 'suspended' ? 'bg-gradient-to-r from-rose-600 to-red-600 text-white shadow-lg shadow-rose-600/30' : 'bg-slate-900/90 text-rose-400 hover:text-white border border-rose-500/30' }}">
                <span>Blocked</span>
                <span class="px-1.5 py-0.5 rounded-full text-[10px] bg-white/15">{{ $counts['suspended'] }}</span>
            </a>
        </div>

        <form method="GET" action="{{ route('admin.users.index') }}" class="flex items-center gap-2">
            <input type="hidden" name="role" value="{{ $role }}">
            <input type="hidden" name="status" value="{{ $status }}">
            <input type="search" name="search" value="{{ $search }}" placeholder="Search name, phone, email..." class="px-3.5 py-2 rounded-xl bg-slate-900 border border-slate-800 text-xs text-white placeholder-slate-500 focus:border-fuchsia-500 outline-none w-56">
            <button type="submit" class="px-4 py-2 rounded-xl text-xs font-bold uppercase tracking-wider bg-gradient-to-r from-cyan-500 to-blue-600 text-white shadow-md">
                Search
            </button>
        </form>
    </div>

    <!-- USERS TABLE -->
    <div class="rounded-2xl bg-slate-900/80 backdrop-blur-xl border border-slate-800/80 p-6">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="text-slate-400 uppercase tracking-wider font-semibold border-b border-slate-800">
                    <tr>
                        <th class="py-3 px-3">User / Account</th>
                        <th class="py-3 px-3">Role</th>
                        <th class="py-3 px-3">Location</th>
                        <th class="py-3 px-3">Activity</th>
                        <th class="py-3 px-3">Status</th>
                        <th class="py-3 px-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/60">
                    @forelse ($users as $u)
                        @php
                            $roleBadge = match($u->role) {
                                'admin' => 'bg-gradient-to-r from-violet-600 to-fuchsia-600 text-white',
                                'support' => 'bg-gradient-to-r from-cyan-500 to-blue-600 text-white',
                                'provider' => 'bg-gradient-to-r from-amber-500 to-orange-500 text-white',
                                default => 'bg-slate-800 text-slate-300',
                            };
                        @endphp
                        <tr class="hover:bg-slate-800/30 transition">
                            <td class="py-4 px-3">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 rounded-xl bg-gradient-to-tr from-violet-600 to-pink-500 p-0.5 shrink-0">
                                        <div class="w-full h-full bg-slate-950 rounded-[10px] flex items-center justify-center font-bold text-white text-sm">
                                            {{ strtoupper(substr($u->full_name, 0, 1)) }}
                                        </div>
                                    </div>
                                    <div>
                                        <div class="font-bold text-white text-sm">{{ $u->full_name }}</div>
                                        <div class="text-slate-400 font-mono">{{ $u->phone }}</div>
                                        <div class="text-slate-500">{{ $u->email ?? 'No Email' }}</div>
                                    </div>
                                </div>
                            </td>

                            <td class="py-4 px-3">
                                <span class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider {{ $roleBadge }}">
                                    {{ $u->role }}
                                </span>
                                @if ($u->provider)
                                    <div class="text-[10px] text-slate-400 mt-1">
                                        KYC: <span class="uppercase font-semibold">{{ $u->provider->verification }}</span>
                                    </div>
                                @endif
                            </td>

                            <td class="py-4 px-3 text-slate-300">
                                {{ $u->defaultAddress?->city?->name ?? '—' }}
                                @if ($u->defaultAddress?->pincode)
                                    <span class="block text-[11px] text-slate-500 font-mono">{{ $u->defaultAddress->pincode }}</span>
                                @endif
                            </td>

                            <td class="py-4 px-3 text-slate-300 font-mono">
                                <div>{{ $u->bookings_count }} bookings</div>
                                <div class="text-slate-500">{{ $u->support_tickets_count }} tickets</div>
                            </td>

                            <td class="py-4 px-3">
                                @if ($u->status === 'active')
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider bg-emerald-500/20 text-emerald-300 border border-emerald-500/30">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                                        Active
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider bg-rose-500/20 text-rose-300 border border-rose-500/30">
                                        <span class="w-1.5 h-1.5 rounded-full bg-rose-400"></span>
                                        Blocked
                                    </span>
                                @endif
                            </td>

                            <td class="py-4 px-3 text-right">
                                <div class="inline-flex items-center gap-2">
                                    <a href="{{ route('admin.users.show', $u->id) }}" class="px-3 py-1.5 rounded-lg text-[10px] font-bold uppercase tracking-wider bg-gradient-to-r from-cyan-500 to-blue-600 text-white shadow-md hover:opacity-90">
                                        View Details
                                    </a>

                                    @if ($u->id !== Auth::id())
                                        <form method="POST" action="{{ route('admin.users.toggle-block', $u->id) }}">
                                            @csrf
                                            <button type="submit" class="px-3 py-1.5 rounded-lg text-[10px] font-bold uppercase tracking-wider transition {{ $u->status === 'active' ? 'bg-gradient-to-r from-rose-500 to-red-600 text-white shadow-md shadow-rose-500/20' : 'bg-gradient-to-r from-emerald-500 to-teal-500 text-white shadow-md shadow-emerald-500/20' }}">
                                                {{ $u->status === 'active' ? 'Block' : 'Unblock' }}
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-12 text-center text-slate-500">
                                No users found matching your filters.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-6">
            {{ $users->links() }}
        </div>
    </div>
@endsection

