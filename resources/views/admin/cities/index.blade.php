@extends('layouts.admin', ['title' => 'Cities & Arrival ETA Management'])

@section('header_title', 'Cities & Arrival ETA')

@section('header_actions')
    <a href="{{ route('admin.dashboard') }}" class="px-4 py-2 rounded-xl text-xs font-semibold bg-slate-800 text-slate-300 hover:text-white transition">
        &larr; Back to Dashboard
    </a>
@endsection

@section('content')
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        <!-- LEFT: Add City Form -->
        <div>
            <div class="rounded-2xl bg-slate-900/80 backdrop-blur-xl border border-slate-800/80 p-6">
                <h3 class="text-sm font-bold uppercase tracking-wider text-white mb-4 flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-gradient-to-r from-violet-500 to-fuchsia-500"></span>
                    Add Service City
                </h3>

                <form method="POST" action="{{ route('admin.cities.store') }}" class="space-y-4">
                    @csrf
                    <div>
                        <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-1.5">City Name</label>
                        <input type="text" name="name" required placeholder="e.g. Jaipur, Chennai, Indore" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-800 text-sm text-white placeholder-slate-600 focus:border-fuchsia-500 outline-none">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-1.5">State</label>
                        <input type="text" name="state" required placeholder="e.g. Rajasthan, Tamil Nadu" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-800 text-sm text-white placeholder-slate-600 focus:border-fuchsia-500 outline-none">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-1.5">Avg Arrival ETA (mins)</label>
                        <input type="number" name="eta_mins" value="40" min="10" max="180" required class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-800 text-sm text-white focus:border-fuchsia-500 outline-none">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-1.5">Sample Locality (Optional)</label>
                        <input type="text" name="sample_area" placeholder="e.g. C-Scheme, Ashok Nagar, Jaipur 302001" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-800 text-sm text-white placeholder-slate-600 focus:border-fuchsia-500 outline-none">
                    </div>

                    <button type="submit" class="w-full py-2.5 rounded-xl text-xs font-bold uppercase tracking-wider bg-gradient-to-r from-violet-600 via-fuchsia-600 to-pink-600 hover:from-violet-500 hover:via-fuchsia-500 hover:to-pink-500 text-white shadow-lg shadow-fuchsia-600/25 hover:-translate-y-0.5 transition-all duration-200">
                        Add City
                    </button>
                </form>
            </div>
        </div>

        <!-- RIGHT: Cities List -->
        <div class="lg:col-span-2">
            <div class="rounded-2xl bg-slate-900/80 backdrop-blur-xl border border-slate-800/80 p-6">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="text-slate-400 uppercase tracking-wider font-semibold border-b border-slate-800">
                            <tr>
                                <th class="py-3 px-3">City</th>
                                <th class="py-3 px-3">State</th>
                                <th class="py-3 px-3">Live ETA</th>
                                <th class="py-3 px-3">Sample Area</th>
                                <th class="py-3 px-3 text-right">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-800/60">
                            @forelse ($cities as $city)
                                <tr class="hover:bg-slate-800/30 transition">
                                    <td class="py-3.5 px-3 font-bold text-white text-sm">{{ $city->name }}</td>
                                    <td class="py-3.5 px-3 text-slate-300">{{ $city->state }}</td>
                                    <td class="py-3.5 px-3 font-mono text-amber-400 font-bold">{{ $city->eta_mins ?? 40 }} mins</td>
                                    <td class="py-3.5 px-3 text-slate-400">{{ $city->sample_area ?? '—' }}</td>
                                    <td class="py-3.5 px-3 text-right">
                                        <form method="POST" action="{{ route('admin.cities.toggle', $city->id) }}">
                                            @csrf
                                            <button type="submit" class="px-3 py-1.5 rounded-lg text-[10px] font-bold uppercase tracking-wider transition {{ $city->is_active ? 'bg-gradient-to-r from-emerald-500 to-teal-500 text-white shadow-md shadow-emerald-500/20' : 'bg-slate-800 text-slate-400 hover:text-white' }}">
                                                {{ $city->is_active ? 'Active' : 'Inactive' }}
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="py-8 text-center text-slate-500">No cities configured yet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection

