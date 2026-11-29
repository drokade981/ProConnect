@extends('layouts.admin', ['title' => 'Spotlight Banners Management'])

@section('header_title', 'Spotlight Promo Banners')

@section('header_actions')
    <a href="{{ route('admin.dashboard') }}" class="px-4 py-2 rounded-xl text-xs font-semibold bg-slate-800 text-slate-300 hover:text-white transition">
        &larr; Back to Dashboard
    </a>
@endsection

@section('content')
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        <!-- LEFT: Add Banner Form -->
        <div>
            <div class="rounded-2xl bg-slate-900/80 backdrop-blur-xl border border-slate-800/80 p-6">
                <h3 class="text-sm font-bold uppercase tracking-wider text-white mb-4 flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-gradient-to-r from-amber-400 to-rose-500"></span>
                    Create Spotlight Banner
                </h3>

                <form method="POST" action="{{ route('admin.banners.store') }}" class="space-y-4">
                    @csrf
                    <div>
                        <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-1.5">Tag Pill</label>
                        <input type="text" name="tag" required placeholder="e.g. Summer Special, 25% Off" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-800 text-sm text-white placeholder-slate-600 focus:border-fuchsia-500 outline-none">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-1.5">Banner Title</label>
                        <input type="text" name="title" required placeholder="e.g. Jet-Pump AC Service at ₹499" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-800 text-sm text-white placeholder-slate-600 focus:border-fuchsia-500 outline-none">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-1.5">Description</label>
                        <textarea name="description" rows="2" placeholder="Short promo details..." class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-800 text-sm text-white placeholder-slate-600 focus:border-fuchsia-500 outline-none"></textarea>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-1.5">CTA Button</label>
                            <input type="text" name="cta_text" required value="Book Now" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-800 text-xs text-white focus:border-fuchsia-500 outline-none">
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-1.5">Target Anchor/URL</label>
                            <input type="text" name="target_url" required value="#most-booked" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-800 text-xs text-white focus:border-fuchsia-500 outline-none">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-1.5">Gradient Theme</label>
                        <select name="bg_gradient" required class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-800 text-xs text-slate-300 focus:border-fuchsia-500 outline-none">
                            <option value="linear-gradient(135deg, #1F2A6B 0%, #7C5CFF 100%)">Indigo &rarr; Violet</option>
                            <option value="linear-gradient(135deg, #FF4D9D 0%, #FF5E57 100%)">Pink &rarr; Coral</option>
                            <option value="linear-gradient(135deg, #0D9488 0%, #14B8A6 100%)">Deep Teal &rarr; Teal</option>
                            <option value="linear-gradient(135deg, #E07D00 0%, #FF9F1C 100%)">Saffron &rarr; Amber</option>
                        </select>
                    </div>

                    <button type="submit" class="w-full py-2.5 rounded-xl text-xs font-bold uppercase tracking-wider bg-gradient-to-r from-amber-500 via-orange-500 to-rose-500 hover:from-amber-400 hover:via-orange-400 hover:to-rose-400 text-white shadow-lg shadow-amber-500/25 hover:-translate-y-0.5 transition-all duration-200">
                        Create Banner
                    </button>
                </form>
            </div>
        </div>

        <!-- RIGHT: Banners Grid -->
        <div class="lg:col-span-2 space-y-4">
            @forelse ($banners as $banner)
                <div class="rounded-2xl p-6 border border-white/10 shadow-lg flex flex-col sm:flex-row sm:items-center justify-between gap-4" style="background: {{ $banner->bg_gradient }}">
                    <div class="text-white space-y-1">
                        <span class="inline-block px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-white/20">
                            {{ $banner->tag }}
                        </span>
                        <h4 class="text-lg font-extrabold">{{ $banner->title }}</h4>
                        <p class="text-xs text-white/85">{{ $banner->description }}</p>
                        <div class="text-[11px] font-mono text-white/75 pt-1">
                            CTA: {{ $banner->cta_text }} &middot; Target: {{ $banner->target_url }}
                        </div>
                    </div>

                    <div class="flex items-center gap-2 shrink-0">
                        <form method="POST" action="{{ route('admin.banners.toggle', $banner->id) }}">
                            @csrf
                            <button type="submit" class="px-3 py-1.5 rounded-lg text-[10px] font-bold uppercase tracking-wider transition {{ $banner->is_active ? 'bg-emerald-500 text-white shadow-md' : 'bg-slate-950/70 text-slate-300' }}">
                                {{ $banner->is_active ? 'Active' : 'Inactive' }}
                            </button>
                        </form>

                        <form method="POST" action="{{ route('admin.banners.destroy', $banner->id) }}" onsubmit="return confirm('Delete this banner?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="px-3 py-1.5 rounded-lg text-[10px] font-bold uppercase tracking-wider bg-rose-600/80 hover:bg-rose-600 text-white transition">
                                Delete
                            </button>
                        </form>
                    </div>
                </div>
            @empty
                <div class="p-12 text-center text-slate-500 bg-slate-900/40 rounded-2xl border border-slate-800">
                    No spotlight banners created yet.
                </div>
            @endforelse
        </div>
    </div>
@endsection

