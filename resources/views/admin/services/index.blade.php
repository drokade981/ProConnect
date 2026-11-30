@extends('layouts.admin', ['title' => 'Services Catalog Management'])

@section('header_title', 'Marketplace Services Catalog')

@section('header_actions')
    <a href="{{ route('admin.dashboard') }}" class="px-4 py-2 rounded-xl text-xs font-semibold bg-slate-800 text-slate-300 hover:text-white transition">
        &larr; Back to Dashboard
    </a>
@endsection

@section('content')
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        <!-- LEFT: Add New Category & Service Forms -->
        <div class="space-y-6">
            <!-- Form 1: Add Category -->
            <div class="rounded-2xl bg-slate-900/80 backdrop-blur-xl border border-slate-800/80 p-6">
                <h3 class="text-sm font-bold uppercase tracking-wider text-white mb-4 flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-gradient-to-r from-violet-500 to-fuchsia-500"></span>
                    Create Category
                </h3>

                <form method="POST" action="{{ route('admin.services.category.store') }}" class="space-y-4">
                    @csrf
                    <div>
                        <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-1.5">Category Name</label>
                        <input type="text" name="name" required placeholder="e.g. Electrician, Plumbing, Beauty" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-800 text-sm text-white placeholder-slate-600 focus:border-fuchsia-500 focus:ring-1 focus:ring-fuchsia-500 outline-none">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-1.5">Parent Category (Optional)</label>
                        <select name="parent_id" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-800 text-sm text-slate-300 focus:border-fuchsia-500 outline-none">
                            <option value="">-- None (Top Level) --</option>
                            @foreach ($categories as $cat)
                                <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-1.5">Avg Arrival (mins)</label>
                            <input type="number" name="avg_arrival_mins" value="35" min="10" max="180" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-800 text-xs text-white focus:border-fuchsia-500 outline-none">
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-1.5">Icon</label>
                            <select name="icon_key" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-800 text-xs text-slate-300 focus:border-fuchsia-500 outline-none">
                                <option value="sparkles">Beauty / Sparkles</option>
                                <option value="scissors">Salon / Scissors</option>
                                <option value="broom">Cleaning / Broom</option>
                                <option value="wind">AC / Appliance</option>
                                <option value="wrench">Repairs / Wrench</option>
                                <option value="stethoscope">Doctor / Medical</option>
                                <option value="compass">Engineer / Compass</option>
                                <option value="users">Labour / Helpers</option>
                            </select>
                        </div>
                    </div>

                    <div class="flex items-center gap-2">
                        <input type="checkbox" id="show_in_rows" name="show_in_rows" value="1" checked class="rounded bg-slate-950 border-slate-800 text-fuchsia-600 focus:ring-fuchsia-500">
                        <label for="show_in_rows" class="text-xs text-slate-300">Show as scrollable row on landing page</label>
                    </div>

                    <div class="flex items-center gap-2">
                        <input type="checkbox" id="requires_license" name="requires_license" value="1" class="rounded bg-slate-950 border-slate-800 text-fuchsia-600 focus:ring-fuchsia-500">
                        <label for="requires_license" class="text-xs text-slate-300">Requires verified license (e.g. Doctor, Electrician)</label>
                    </div>

                    <button type="submit" class="w-full py-2.5 rounded-xl text-xs font-bold uppercase tracking-wider bg-gradient-to-r from-violet-600 via-fuchsia-600 to-pink-600 hover:from-violet-500 hover:via-fuchsia-500 hover:to-pink-500 text-white shadow-lg shadow-fuchsia-600/25 hover:-translate-y-0.5 active:translate-y-0 transition-all duration-200">
                        Create Category
                    </button>
                </form>
            </div>

            <!-- Form 2: Add Service -->
            <div class="rounded-2xl bg-slate-900/80 backdrop-blur-xl border border-slate-800/80 p-6">
                <h3 class="text-sm font-bold uppercase tracking-wider text-white mb-4 flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-gradient-to-r from-cyan-400 to-blue-600"></span>
                    Add Service to Catalog
                </h3>

                <form method="POST" action="{{ route('admin.services.service.store') }}" class="space-y-4">
                    @csrf
                    <div>
                        <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-1.5">Category</label>
                        <select name="category_id" required class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-800 text-sm text-slate-300 focus:border-cyan-500 outline-none">
                            @foreach ($categories as $cat)
                                <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-1.5">Service Name</label>
                        <input type="text" name="name" required placeholder="e.g. AC Deep Cleaning, Tap Leakage Repair" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-800 text-sm text-white placeholder-slate-600 focus:border-cyan-500 outline-none">
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-1.5">Pricing Model</label>
                            <select name="pricing_model" required class="w-full px-3 py-2.5 rounded-xl bg-slate-950 border border-slate-800 text-xs text-slate-300 focus:border-cyan-500 outline-none">
                                <option value="fixed">Fixed Price</option>
                                <option value="hourly">Hourly Rate</option>
                                <option value="per_unit">Per Unit</option>
                                <option value="quote">Quote on Visit</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-1.5">Mode</label>
                            <select name="mode" required class="w-full px-3 py-2.5 rounded-xl bg-slate-950 border border-slate-800 text-xs text-slate-300 focus:border-cyan-500 outline-none">
                                <option value="at_customer">At Customer</option>
                                <option value="at_provider">At Provider</option>
                                <option value="online">Online</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-1.5">Base Price (₹)</label>
                            <input type="number" step="0.01" name="base_price" placeholder="499.00" class="w-full px-3 py-2.5 rounded-xl bg-slate-950 border border-slate-800 text-xs text-white placeholder-slate-600 focus:border-cyan-500 outline-none">
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-1.5">City</label>
                            <select name="city_id" class="w-full px-3 py-2.5 rounded-xl bg-slate-950 border border-slate-800 text-xs text-slate-300 focus:border-cyan-500 outline-none">
                                <option value="">-- Optional --</option>
                                @foreach ($cities as $city)
                                    <option value="{{ $city->id }}">{{ $city->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="flex items-center gap-2">
                        <input type="checkbox" id="is_most_booked" name="is_most_booked" value="1" class="rounded bg-slate-950 border-slate-800 text-cyan-500 focus:ring-cyan-500">
                        <label for="is_most_booked" class="text-xs text-slate-300">Feature in "Most booked services" row</label>
                    </div>

                    <button type="submit" class="w-full py-2.5 rounded-xl text-xs font-bold uppercase tracking-wider bg-gradient-to-r from-cyan-500 via-teal-500 to-blue-600 hover:from-cyan-400 hover:via-teal-400 hover:to-blue-500 text-white shadow-lg shadow-cyan-500/25 hover:-translate-y-0.5 active:translate-y-0 transition-all duration-200">
                        Add Service
                    </button>
                </form>
            </div>
        </div>

        <!-- RIGHT: Current Catalog Hierarchy (2 cols) -->
        <div class="lg:col-span-2 space-y-6">
            @forelse ($categories as $cat)
                <div class="rounded-2xl bg-slate-900/80 backdrop-blur-xl border border-slate-800/80 p-6 space-y-4">
                    <div class="flex items-center justify-between pb-3 border-b border-slate-800">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-xl bg-gradient-to-tr from-violet-600 to-pink-500 flex items-center justify-center font-bold text-white shadow-md shadow-pink-500/20">
                                {{ strtoupper(substr($cat->name, 0, 1)) }}
                            </div>
                            <div>
                                <h4 class="text-base font-bold text-white">{{ $cat->name }}</h4>
                                <span class="text-xs text-slate-400 font-mono">{{ $cat->services->count() }} services configured</span>
                            </div>
                        </div>

                        <div class="flex items-center gap-2">
                            <form method="POST" action="{{ route('admin.services.category.toggle', $cat->id) }}">
                                @csrf
                                <button type="submit" class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider transition {{ $cat->is_active ? 'bg-emerald-500/20 text-emerald-300 border border-emerald-500/30 hover:bg-emerald-500/30' : 'bg-rose-500/20 text-rose-400 border border-rose-500/30 hover:bg-rose-500/30' }}">
                                    {{ $cat->is_active ? 'Category Active' : 'Inactive Category' }}
                                </button>
                            </form>

                            @if ($cat->requires_license)
                                <span class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider bg-amber-500/20 text-amber-400 border border-amber-500/30">
                                    License Required
                                </span>
                            @endif
                        </div>
                    </div>

                    <!-- Services list under category -->
                    <div class="divide-y divide-slate-800/60">
                        @forelse ($cat->services as $service)
                            <div class="py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3" data-service-row="{{ $service->id }}">
                                <div>
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <h5 class="text-sm font-bold text-white">{{ $service->name }}</h5>
                                        <span class="text-[10px] font-semibold px-2 py-0.5 rounded bg-slate-800 text-slate-300 uppercase tracking-wide">
                                            {{ $service->pricing_model }}
                                        </span>
                                        <span class="text-[10px] font-semibold px-2 py-0.5 rounded bg-slate-800 text-cyan-400">
                                            {{ $service->mode }}
                                        </span>
                                    </div>
                                    <p class="text-xs text-slate-400 mt-0.5">Estimated Duration: {{ $service->duration_min ?? 60 }} mins</p>
                                    <div class="js-service-response mt-1.5 empty:hidden"></div>
                                </div>

                                <div class="flex items-center gap-3 flex-wrap">
                                    @php
                                        $displayPrice = number_format((float) ($service->cityPrices->first()?->base_price ?? $service->base_price ?? 499), 2, '.', '');
                                    @endphp
                                    <div class="js-price-wrapper inline-flex items-center gap-2">
                                        <!-- Read-only price + Edit Icon -->
                                        <div class="js-price-view inline-flex items-center gap-1.5">
                                            <span class="text-sm font-bold text-emerald-400 font-mono">
                                                ₹<span class="js-price-display">{{ number_format((float) $displayPrice, 2) }}</span>
                                            </span>
                                            <button type="button" class="js-edit-price-btn p-1.5 rounded-lg text-slate-400 hover:text-cyan-400 hover:bg-slate-800/80 transition" title="Edit price" aria-label="Edit price for {{ $service->name }}">
                                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" />
                                                </svg>
                                            </button>
                                        </div>

                                        <!-- Editable form (hidden & disabled until edit icon clicked) -->
                                        <form method="POST" action="{{ route('admin.services.update-price', $service->id) }}" class="js-update-price-form hidden items-center gap-1.5" data-original-price="{{ $displayPrice }}">
                                            @csrf
                                            <div class="relative flex items-center">
                                                <span class="absolute left-2.5 text-xs font-bold text-emerald-400 pointer-events-none">₹</span>
                                                <input type="number" step="0.01" min="0" name="base_price" value="{{ $displayPrice }}" disabled required aria-label="Price for {{ $service->name }}" class="w-24 pl-6 pr-2 py-1 rounded-lg bg-slate-950 border border-cyan-500/60 text-xs font-mono font-bold text-emerald-400 focus:border-cyan-400 outline-none">
                                            </div>
                                            <button type="submit" class="js-price-btn inline-flex items-center justify-center gap-1 px-2.5 py-1.5 rounded-lg text-[10px] font-bold uppercase tracking-wider bg-gradient-to-r from-cyan-500 to-blue-600 text-white shadow-md shadow-cyan-500/20 hover:opacity-90 transition">
                                                Save
                                            </button>
                                            <button type="button" class="js-cancel-price-btn p-1.5 rounded-lg text-slate-400 hover:text-rose-400 hover:bg-slate-800/80 transition" title="Cancel" aria-label="Cancel editing price">
                                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                                                </svg>
                                            </button>
                                        </form>
                                    </div>

                                    <form method="POST" action="{{ route('admin.services.toggle', $service->id) }}" class="js-toggle-service-form" data-service-id="{{ $service->id }}">
                                        @csrf
                                        <button type="submit" class="js-toggle-btn inline-flex items-center justify-center gap-1.5 px-3 py-1.5 rounded-lg text-[10px] font-bold uppercase tracking-wider transition-all duration-200 {{ $service->is_active ? 'bg-gradient-to-r from-emerald-500 to-teal-500 text-white shadow-md shadow-emerald-500/20 hover:opacity-90' : 'bg-slate-800 text-slate-400 hover:text-white' }}">
                                            {{ $service->is_active ? 'Active' : 'Inactive' }}
                                        </button>
                                    </form>
                                </div>
                            </div>
                        @empty
                            <p class="text-xs text-slate-500 py-3 italic">No services created under this category yet.</p>
                        @endforelse
                    </div>
                </div>
            @empty
                <div class="p-12 text-center text-slate-500 bg-slate-900/40 rounded-2xl border border-slate-800">
                    No categories or services found. Create one using the form on the left!
                </div>
            @endforelse
        </div>
    </div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        const activeClasses = ['bg-gradient-to-r', 'from-emerald-500', 'to-teal-500', 'text-white', 'shadow-md', 'shadow-emerald-500/20', 'hover:opacity-90'];
        const inactiveClasses = ['bg-slate-800', 'text-slate-400', 'hover:text-white'];

        document.querySelectorAll('.js-toggle-service-form').forEach((form) => {
            form.addEventListener('submit', async (event) => {
                event.preventDefault();

                const button = form.querySelector('.js-toggle-btn');
                const serviceRow = form.closest('[data-service-row]');
                const responseSlot = serviceRow ? serviceRow.querySelector('.js-service-response') : null;

                if (!button) return;

                const originalText = button.textContent.trim();
                const spinnerSvg = '<svg class="animate-spin h-3 w-3 text-current" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>';

                button.disabled = true;
                button.classList.add('opacity-75', 'cursor-wait');
                button.innerHTML = `${spinnerSvg}<span>${originalText}</span>`;

                try {
                    const response = await fetch(form.action, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': csrfToken,
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                    });

                    const data = await response.json().catch(() => ({}));

                    if (!response.ok || data.success === false) {
                        const errorMessage = data.message || 'Unable to update service status. Please try again.';
                        button.textContent = originalText;

                        if (data.category_inactive && responseSlot) {
                            responseSlot.innerHTML = '';
                            const note = document.createElement('span');
                            note.className = 'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-[11px] font-semibold bg-rose-500/15 text-rose-300 border border-rose-500/30';
                            note.textContent = errorMessage;
                            responseSlot.appendChild(note);
                        }

                        if (typeof window.showToast === 'function') {
                            window.showToast(errorMessage, 'error');
                        }
                        return;
                    }

                    // Update button state without page reload
                    const isActive = Boolean(data.is_active);
                    button.textContent = isActive ? 'Active' : 'Inactive';
                    if (isActive) {
                        button.classList.remove(...inactiveClasses);
                        button.classList.add(...activeClasses);
                    } else {
                        button.classList.remove(...activeClasses);
                        button.classList.add(...inactiveClasses);
                    }

                    if (responseSlot) {
                        responseSlot.innerHTML = '';
                        if (data.category_inactive) {
                            const note = document.createElement('span');
                            note.className = 'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-[11px] font-semibold bg-amber-500/15 text-amber-300 border border-amber-500/30';
                            note.textContent = 'Parent category is currently inactive.';
                            responseSlot.appendChild(note);
                        }
                    }

                    if (typeof window.showToast === 'function') {
                        window.showToast(data.message || 'Service status updated.', 'success');
                    }
                } catch (err) {
                    button.textContent = originalText;
                    if (typeof window.showToast === 'function') {
                        window.showToast('Network error while updating service status.', 'error');
                    }
                } finally {
                    button.disabled = false;
                    button.classList.remove('opacity-75', 'cursor-wait');
                }
            });
        });

        // Click Edit icon to unlock price input, Cancel/Escape to lock it back
        document.querySelectorAll('.js-price-wrapper').forEach((wrapper) => {
            const viewBox = wrapper.querySelector('.js-price-view');
            const displaySpan = wrapper.querySelector('.js-price-display');
            const editBtn = wrapper.querySelector('.js-edit-price-btn');
            const form = wrapper.querySelector('.js-update-price-form');
            const priceInput = form?.querySelector('input[name="base_price"]');
            const cancelBtn = form?.querySelector('.js-cancel-price-btn');
            const saveBtn = form?.querySelector('.js-price-btn');

            if (!viewBox || !editBtn || !form || !priceInput) return;

            const openEdit = () => {
                viewBox.classList.add('hidden');
                form.classList.remove('hidden');
                form.classList.add('inline-flex');
                priceInput.disabled = false;
                priceInput.focus();
                priceInput.select();
            };

            const closeEdit = (resetValue = true) => {
                if (resetValue) {
                    priceInput.value = form.dataset.originalPrice || priceInput.value;
                }
                priceInput.disabled = true;
                form.classList.add('hidden');
                form.classList.remove('inline-flex');
                viewBox.classList.remove('hidden');
            };

            editBtn.addEventListener('click', openEdit);
            cancelBtn?.addEventListener('click', () => closeEdit(true));
            priceInput.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') closeEdit(true);
            });

            form.addEventListener('submit', async (event) => {
                event.preventDefault();
                if (!saveBtn) return;

                const originalText = saveBtn.textContent.trim();
                const spinnerSvg = '<svg class="animate-spin h-3 w-3 text-current" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>';

                saveBtn.disabled = true;
                saveBtn.classList.add('opacity-75', 'cursor-wait');
                saveBtn.innerHTML = `${spinnerSvg}<span>Saving</span>`;

                try {
                    const response = await fetch(form.action, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        body: JSON.stringify({ base_price: priceInput.value }),
                    });

                    const data = await response.json().catch(() => ({}));
                    if (!response.ok || data.success === false) {
                        const msg = data.message || 'Unable to update price.';
                        if (typeof window.showToast === 'function') window.showToast(msg, 'error');
                        return;
                    }

                    if (data.base_price) {
                        priceInput.value = data.base_price;
                        form.dataset.originalPrice = data.base_price;
                        if (displaySpan) {
                            displaySpan.textContent = Number(data.base_price).toLocaleString('en-IN', {
                                minimumFractionDigits: 2,
                                maximumFractionDigits: 2,
                            });
                        }
                    }

                    closeEdit(false);
                    if (typeof window.showToast === 'function') {
                        window.showToast(data.message || 'Price updated.', 'success');
                    }
                } catch (err) {
                    if (typeof window.showToast === 'function') {
                        window.showToast('Network error while updating price.', 'error');
                    }
                } finally {
                    saveBtn.disabled = false;
                    saveBtn.classList.remove('opacity-75', 'cursor-wait');
                    saveBtn.textContent = originalText;
                }
            });
        });
    });
</script>
@endpush

