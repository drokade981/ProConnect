@extends('layouts.admin', ['title' => 'Support & Disputes'])

@section('header_title', 'Support Tickets & Disputes')

@section('header_actions')
    <a href="{{ route('admin.dashboard') }}" class="px-4 py-2 rounded-xl text-xs font-semibold bg-slate-800 text-slate-300 hover:text-white transition">
        &larr; Back to Dashboard
    </a>
@endsection

@section('content')
    <div class="rounded-2xl bg-slate-900/80 backdrop-blur-xl border border-slate-800/80 p-6 space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2 text-xs">
                @php
                    $filterOptions = [
                        'all' => 'All',
                        'open' => 'Submitted',
                        'in_progress' => 'In Review',
                        'resolved' => 'Resolved',
                        'closed' => 'Closed',
                    ];
                @endphp
                @foreach ($filterOptions as $key => $label)
                    <a href="{{ route('admin.tickets.index', $key === 'all' ? [] : ['status' => $key]) }}"
                       class="px-3 py-1.5 rounded-lg font-semibold transition {{ ($status ?? 'all') === $key ? 'bg-indigo-600 text-white' : 'bg-slate-800 text-slate-400 hover:text-white' }}">
                        {{ $label }}
                    </a>
                @endforeach
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="text-slate-400 uppercase tracking-wider font-semibold border-b border-slate-800 pb-3">
                    <tr>
                        <th class="py-3 px-3">Ticket ID</th>
                        <th class="py-3 px-3">Category</th>
                        <th class="py-3 px-3">Raised By</th>
                        <th class="py-3 px-3">Booking #</th>
                        <th class="py-3 px-3">Description</th>
                        <th class="py-3 px-3">Status</th>
                        <th class="py-3 px-3 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/60 font-medium text-slate-300">
                    @forelse ($tickets as $ticket)
                        <tr class="hover:bg-slate-800/30 transition">
                            <td class="py-4 px-3 font-mono text-slate-400">
                                #{{ substr($ticket->id, 0, 8) }}
                            </td>
                            <td class="py-4 px-3">
                                @php
                                    $catColor = match($ticket->category) {
                                        'safety', 'damage' => 'bg-rose-500/20 text-rose-400 border-rose-500/30',
                                        'overcharge' => 'bg-amber-500/20 text-amber-400 border-amber-500/30',
                                        default => 'bg-cyan-500/20 text-cyan-400 border-cyan-500/30',
                                    };
                                @endphp
                                <span class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider border {{ $catColor }}">
                                    {{ str_replace('_', ' ', $ticket->category) }}
                                </span>
                            </td>
                            <td class="py-4 px-3 font-semibold text-white">
                                {{ $ticket->raisedByUser->name ?? 'User' }}
                            </td>
                            <td class="py-4 px-3 font-mono text-slate-400">
                                @if ($ticket->booking_id)
                                    #{{ substr($ticket->booking_id, 0, 8) }}
                                @else
                                    General
                                @endif
                            </td>
                            <td class="py-4 px-3 max-w-xs text-slate-400">
                                <div class="text-slate-200">{{ $ticket->description }}</div>
                                @if ($ticket->messages->isNotEmpty())
                                    <div class="mt-2 space-y-1.5 border-l-2 border-slate-700 pl-2.5">
                                        @foreach ($ticket->messages as $msg)
                                            <div class="text-[11px] leading-snug">
                                                <span class="font-bold {{ $msg->sender_role === 'customer' ? 'text-amber-400' : 'text-emerald-400' }}">
                                                    {{ $msg->sender_role === 'customer' ? ($msg->sender?->full_name ?? 'Customer') : 'Admin' }}
                                                    ({{ ucfirst(str_replace('_', ' ', $msg->action)) }}):
                                                </span>
                                                <span class="text-slate-300">{{ $msg->message }}</span>
                                            </div>
                                        @endforeach
                                    </div>
                                @endif
                            </td>
                            <td class="py-4 px-3">
                                @php
                                    $statusLabel = match ($ticket->status) {
                                        'open' => 'Submitted',
                                        'in_progress' => 'In Review',
                                        'resolved' => 'Resolved',
                                        'closed' => 'Closed',
                                        default => ucfirst(str_replace('_', ' ', $ticket->status)),
                                    };
                                    $statusBadge = match ($ticket->status) {
                                        'resolved' => 'bg-gradient-to-r from-emerald-500 to-teal-500 text-white',
                                        'in_progress' => 'bg-gradient-to-r from-blue-500 to-indigo-500 text-white',
                                        'closed' => 'bg-slate-700 text-slate-200',
                                        default => 'bg-gradient-to-r from-amber-500 to-orange-500 text-white',
                                    };
                                @endphp
                                <span class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider {{ $statusBadge }}">
                                    {{ $statusLabel }}
                                </span>
                            </td>
                            <td class="py-4 px-3 text-right">
                                <form method="POST" action="{{ route('admin.tickets.update', $ticket->id) }}" class="inline-flex flex-col items-end gap-2">
                                    @csrf
                                    <div class="inline-flex items-center gap-2">
                                        <select name="status"
                                                onchange="const inp = this.closest('form').querySelector('.js-admin-ticket-msg'); if (inp) inp.required = (this.value === 'resolved');"
                                                style="background-color: #0f172a; color: #f8fafc;"
                                                class="rounded-lg border border-slate-700 text-xs font-medium pl-3 pr-8 py-1.5 min-w-[120px] focus:ring-indigo-500 focus:border-indigo-500">
                                            <option value="open" class="bg-slate-900 text-white" @selected($ticket->status === 'open')>Submitted</option>
                                            <option value="in_progress" class="bg-slate-900 text-white" @selected($ticket->status === 'in_progress')>In Review</option>
                                            <option value="resolved" class="bg-slate-900 text-white" @selected($ticket->status === 'resolved')>Resolved</option>
                                            <option value="closed" class="bg-slate-900 text-white" @selected($ticket->status === 'closed')>Closed</option>
                                        </select>
                                        <button type="submit"
                                                class="px-3 py-1.5 rounded-lg text-[10px] font-bold uppercase tracking-wider bg-indigo-600 hover:bg-indigo-500 text-white shadow-md shadow-indigo-500/20 transition">
                                            Update
                                        </button>
                                    </div>
                                    <input type="text"
                                           name="message"
                                           @required($ticket->status === 'resolved')
                                           placeholder="Resolution / update note..."
                                           style="background-color: #0f172a; color: #f8fafc;"
                                           class="js-admin-ticket-msg w-56 rounded-lg border border-slate-700 text-[11px] px-2.5 py-1 placeholder-slate-500 focus:ring-indigo-500 focus:border-indigo-500" />
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-12 text-center text-slate-500">
                                No support tickets currently open.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-6">
            {{ $tickets->links() }}
        </div>
    </div>
@endsection

