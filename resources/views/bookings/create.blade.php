<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Search &amp; Book a Hunar Service
            </h2>
            <a href="{{ route('bookings.my') }}" class="text-sm font-semibold text-indigo-600 hover:underline">
                My Bookings &rarr;
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if ($errors->any())
                <div class="p-4 rounded-xl bg-red-50 border border-red-200 text-red-700 text-sm">
                    <ul class="list-disc pl-5 space-y-1">
                        @foreach ($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <!-- Search & Filter Bar -->
            <form method="GET" action="{{ route('bookings.create') }}" class="bg-white p-4 rounded-xl shadow-sm flex flex-wrap gap-3 items-center">
                <input type="search" name="q" value="{{ $search }}" placeholder="Search plumber, AC repair, salon, doctor..." class="flex-1 min-w-[220px] rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500" />

                <select name="category_id" class="rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                    <option value="">All Categories</option>
                    @foreach ($categories as $cat)
                        <option value="{{ $cat->id }}" @selected((string) $categoryId === (string) $cat->id)>{{ $cat->name }}</option>
                    @endforeach
                </select>

                <button type="submit" class="px-5 py-2 rounded-lg bg-indigo-600 text-white text-sm font-semibold hover:bg-indigo-500 transition">
                    Search
                </button>
            </form>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <!-- LEFT: Matching Services (2 cols) -->
                <div class="lg:col-span-2 space-y-3">
                    <h3 class="text-sm font-bold uppercase tracking-wider text-gray-500">
                        Available Services ({{ $services->count() }})
                    </h3>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        @forelse ($services as $svc)
                            @php
                                $isSelected = $selectedService && $selectedService->id === $svc->id;
                                $svcPrice = $svc->base_price ?? 499;
                            @endphp
                            <button type="button"
                                    class="js-select-service text-left p-4 rounded-xl border-2 transition bg-white shadow-sm hover:border-indigo-400 {{ $isSelected ? 'border-indigo-600 ring-2 ring-indigo-200' : 'border-gray-200' }}"
                                    data-service-id="{{ $svc->id }}">
                                <div class="flex justify-between items-start gap-2">
                                    <div>
                                        <span class="text-[11px] font-semibold uppercase tracking-wide text-indigo-600">
                                            {{ $svc->category?->name }}
                                        </span>
                                        <h4 class="font-bold text-gray-900 mt-0.5">{{ $svc->name }}</h4>
                                    </div>
                                    <span class="text-sm font-extrabold text-emerald-600 font-mono">
                                        ₹{{ number_format((float) $svcPrice, 0) }}
                                    </span>
                                </div>
                                <p class="text-xs text-gray-500 mt-2">
                                    Duration: {{ $svc->duration_min ?? 45 }} mins &middot; Rating: ★ {{ number_format((float) ($svc->rating ?? 4.8), 1) }}
                                </p>
                            </button>
                        @empty
                            <div class="col-span-2 p-8 text-center bg-white rounded-xl text-gray-500">
                                No services found matching your search.
                            </div>
                        @endforelse
                    </div>
                </div>

                <!-- RIGHT: Transparent Charges & Checkout Form -->
                <div>
                    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 sticky top-6 space-y-5">
                        <h3 class="text-lg font-bold text-gray-900">Booking Summary &amp; Charges</h3>

                        <form method="POST" action="{{ route('bookings.store') }}" class="space-y-4">
                            @csrf
                            <input type="hidden" id="book_service_id" name="service_id" value="{{ $selectedService?->id }}" />

                            <!-- Transparent Charges Box -->
                            <div class="p-4 rounded-xl bg-indigo-50 border border-indigo-100 space-y-2 text-sm">
                                <div class="font-bold text-indigo-950" id="quote-service-name">
                                    {{ $initialQuote['service_name'] ?? 'Select a service' }}
                                </div>
                                <div class="flex justify-between text-gray-600">
                                    <span>Service Charge (<span id="quote-qty-label">1</span>x)</span>
                                    <span class="font-mono font-semibold" id="quote-subtotal">₹{{ number_format($initialQuote['subtotal'] ?? 0, 2) }}</span>
                                </div>
                                <div class="flex justify-between text-gray-600">
                                    <span>GST (18%)</span>
                                    <span class="font-mono font-semibold" id="quote-tax">₹{{ number_format($initialQuote['tax'] ?? 0, 2) }}</span>
                                </div>
                                <div class="flex justify-between text-emerald-700 font-medium {{ ($initialQuote['discount'] ?? 0) > 0 ? '' : 'hidden' }}" id="quote-discount-row">
                                    <span>Referral Credits (<span id="quote-credits-label">{{ $initialQuote['credits_applied'] ?? 0 }}</span> pts)</span>
                                    <span class="font-mono font-semibold" id="quote-discount">-₹{{ number_format($initialQuote['discount'] ?? 0, 2) }}</span>
                                </div>

                                @if((Auth::user()->credit_balance ?? 0) > 0 && (\App\Models\Setting::getMaxCreditPerBooking() > 0))
                                    <div class="pt-2 border-t border-indigo-200/70">
                                        <label class="flex items-start gap-2.5 cursor-pointer select-none">
                                            <input type="checkbox" name="use_credits" id="use_credits" value="1"
                                                {{ old('use_credits') ? 'checked' : '' }}
                                                class="mt-0.5 rounded border-indigo-300 text-indigo-600 focus:ring-indigo-500">
                                            <span class="text-xs text-indigo-900 leading-snug">
                                                Redeem referral credits
                                                <span class="font-semibold">(Balance: {{ Auth::user()->credit_balance }} pts, max {{ \App\Models\Setting::getMaxCreditPerBooking() }} pts / booking)</span>
                                            </span>
                                        </label>
                                    </div>
                                @endif

                                <div class="border-t border-indigo-200 pt-2 flex justify-between font-extrabold text-indigo-950 text-base">
                                    <span>Total Payable</span>
                                    <span class="font-mono" id="quote-total">₹{{ number_format($initialQuote['total'] ?? 0, 2) }}</span>
                                </div>
                            </div>

                            <!-- Quantity & Scheduled Time -->
                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <label for="book_quantity" class="block text-xs font-bold text-gray-600 uppercase mb-1">Quantity</label>
                                    <input id="book_quantity" name="quantity" type="number" min="1" max="10" value="1" class="w-full rounded-lg border-gray-300 text-sm" />
                                </div>
                                <div>
                                    <label for="book_scheduled" class="block text-xs font-bold text-gray-600 uppercase mb-1">Schedule Slot</label>
                                    <input id="book_scheduled" name="scheduled_start" type="datetime-local" value="{{ now()->addHours(2)->format('Y-m-d\TH:i') }}" required class="w-full rounded-lg border-gray-300 text-sm" />
                                </div>
                            </div>

                            <!-- Address Selection -->
                            @if ($addresses->isNotEmpty())
                                <div>
                                    <label for="book_address_id" class="block text-xs font-bold text-gray-600 uppercase mb-1">Saved Address</label>
                                    <select id="book_address_id" name="address_id" class="w-full rounded-lg border-gray-300 text-sm">
                                        @foreach ($addresses as $addr)
                                            <option value="{{ $addr->id }}" data-city-id="{{ $addr->city_id }}">
                                                {{ $addr->label ?? 'Home' }}: {{ $addr->line1 }}, {{ $addr->city?->name }} ({{ $addr->pincode }})
                                            </option>
                                        @endforeach
                                        <option value="">+ Use a different address</option>
                                    </select>
                                </div>
                            @endif

                            <div id="new-address-fields" class="space-y-3 {{ $addresses->isNotEmpty() ? 'hidden' : '' }}">
                                <div class="grid grid-cols-2 gap-3">
                                    <div>
                                        <label for="book_city_id" class="block text-xs font-bold text-gray-600 uppercase mb-1">City</label>
                                        <select id="book_city_id" name="city_id" class="w-full rounded-lg border-gray-300 text-sm">
                                            @foreach ($cities as $city)
                                                <option value="{{ $city->id }}" @selected((int) $cityIdForQuote === $city->id)>{{ $city->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div>
                                        <label for="book_pincode" class="block text-xs font-bold text-gray-600 uppercase mb-1">Pincode</label>
                                        <input id="book_pincode" name="pincode" type="text" maxlength="6" placeholder="560038" class="w-full rounded-lg border-gray-300 text-sm" />
                                    </div>
                                </div>
                                <div>
                                    <label for="book_line1" class="block text-xs font-bold text-gray-600 uppercase mb-1">Street / Flat Address</label>
                                    <input id="book_line1" name="address_line1" type="text" placeholder="Flat 402, Indiranagar" class="w-full rounded-lg border-gray-300 text-sm" />
                                </div>
                            </div>

                            <!-- Payment Method: Online before accept OR COD after completion -->
                            <div>
                                <label class="block text-xs font-bold text-gray-600 uppercase mb-2">Payment Option</label>
                                <div class="space-y-2 text-sm">
                                    <label class="flex items-start gap-2.5 p-3 rounded-lg border border-gray-200 cursor-pointer hover:bg-gray-50">
                                        <input type="radio" name="payment_method" value="upi" checked class="mt-1 text-indigo-600" />
                                        <div>
                                            <div class="font-bold text-gray-900">Pay Online Now (UPI / Card)</div>
                                            <div class="text-xs text-gray-500">Captured upfront before a professional accepts.</div>
                                        </div>
                                    </label>
                                    <label class="flex items-start gap-2.5 p-3 rounded-lg border border-gray-200 cursor-pointer hover:bg-gray-50">
                                        <input type="radio" name="payment_method" value="cash" class="mt-1 text-indigo-600" />
                                        <div>
                                            <div class="font-bold text-gray-900">Cash on Delivery (COD)</div>
                                            <div class="text-xs text-gray-500">Pay cash directly after the service is completed.</div>
                                        </div>
                                    </label>
                                </div>
                            </div>

                            <div>
                                <label for="book_notes" class="block text-xs font-bold text-gray-600 uppercase mb-1">Notes (Optional)</label>
                                <input id="book_notes" name="customer_notes" type="text" placeholder="Gate code, specific issue..." class="w-full rounded-lg border-gray-300 text-sm" />
                            </div>

                            <button type="submit" class="w-full py-3 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white font-bold text-sm shadow-md transition">
                                Confirm Booking &amp; Notify Pros &rarr;
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const serviceInput = document.getElementById('book_service_id');
            const qtyInput = document.getElementById('book_quantity');
            const addressSelect = document.getElementById('book_address_id');
            const citySelect = document.getElementById('book_city_id');
            const newAddressBox = document.getElementById('new-address-fields');

            async function refreshQuote() {
                if (!serviceInput.value) return;
                const selectedOpt = addressSelect?.options[addressSelect.selectedIndex];
                const cityId = (addressSelect && addressSelect.value && selectedOpt?.dataset.cityId)
                    ? selectedOpt.dataset.cityId
                    : (citySelect?.value || '');

                const useCreditsCheckbox = document.getElementById('use_credits');
                const params = new URLSearchParams({
                    service_id: serviceInput.value,
                    quantity: qtyInput.value || 1,
                    city_id: cityId,
                    use_credits: useCreditsCheckbox && useCreditsCheckbox.checked ? '1' : '0',
                });

                const res = await fetch(`{{ route('api.bookings.quote') }}?${params.toString()}`, {
                    headers: { 'Accept': 'application/json' },
                });
                const data = await res.json().catch(() => null);
                if (!data || !data.quote) return;

                const q = data.quote;
                document.getElementById('quote-service-name').textContent = q.service_name;
                document.getElementById('quote-qty-label').textContent = q.quantity;
                document.getElementById('quote-subtotal').textContent = `₹${Number(q.subtotal).toFixed(2)}`;
                document.getElementById('quote-tax').textContent = `₹${Number(q.tax).toFixed(2)}`;
                const discountRow = document.getElementById('quote-discount-row');
                if (discountRow) {
                    const discountVal = Number(q.discount || 0);
                    discountRow.classList.toggle('hidden', discountVal <= 0);
                    document.getElementById('quote-credits-label').textContent = q.credits_applied || 0;
                    document.getElementById('quote-discount').textContent = `-₹${discountVal.toFixed(2)}`;
                }
                document.getElementById('quote-total').textContent = `₹${Number(q.total).toFixed(2)}`;
            }

            document.querySelectorAll('.js-select-service').forEach((btn) => {
                btn.addEventListener('click', () => {
                    document.querySelectorAll('.js-select-service').forEach((b) => {
                        b.classList.remove('border-indigo-600', 'ring-2', 'ring-indigo-200');
                        b.classList.add('border-gray-200');
                    });
                    btn.classList.remove('border-gray-200');
                    btn.classList.add('border-indigo-600', 'ring-2', 'ring-indigo-200');
                    serviceInput.value = btn.dataset.serviceId;
                    refreshQuote();
                });
            });

            qtyInput?.addEventListener('change', refreshQuote);
            citySelect?.addEventListener('change', refreshQuote);
            document.getElementById('use_credits')?.addEventListener('change', refreshQuote);
            addressSelect?.addEventListener('change', () => {
                if (newAddressBox) {
                    newAddressBox.classList.toggle('hidden', Boolean(addressSelect.value));
                }
                refreshQuote();
            });
        });
    </script>
</x-app-layout>
