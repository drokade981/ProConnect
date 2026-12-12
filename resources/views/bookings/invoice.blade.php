<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4 print:hidden">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Tax Invoice #{{ strtoupper(substr($booking->id, 0, 8)) }}
            </h2>
            <div class="flex items-center gap-3">
                <a href="{{ route('bookings.my') }}" class="text-sm font-semibold text-indigo-600 hover:underline">&larr; My Bookings</a>
                <button type="button" onclick="window.print()"
                        class="px-4 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-bold uppercase tracking-wider transition">
                    Print / Save PDF
                </button>
            </div>
        </div>
    </x-slot>

    <div class="py-8 print:py-0">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8 print:px-0 print:max-w-none">
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-8 space-y-6 print:shadow-none print:border-0 print:p-4">
                <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-4 border-b border-gray-200 pb-6">
                    <div class="flex items-center gap-3">
                        <img src="{{ asset('images/hunar-logo.jpg') }}" alt="HunarApp Logo" class="w-11 h-11 rounded-xl object-cover shadow-sm" />
                        <div>
                            <div class="text-2xl font-extrabold text-indigo-600 leading-tight">{{ config('app.name', 'HunarApp') }}</div>
                            <p class="text-xs text-gray-500 mt-0.5">Verified Home &amp; Professional Services</p>
                        </div>
                    </div>
                    <div class="text-left sm:text-right text-xs text-gray-600 space-y-1">
                        <div class="font-bold text-gray-900 text-sm">INVOICE</div>
                        <div>Ref: <span class="font-mono">#{{ strtoupper(substr($booking->id, 0, 8)) }}</span></div>
                        <div>Date: {{ ($booking->actual_end ?? $booking->created_at)?->format('d M Y') }}</div>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 text-xs text-gray-600">
                    <div class="space-y-1">
                        <div class="font-bold uppercase tracking-wider text-gray-400">Billed To</div>
                        <div class="font-bold text-gray-900 text-sm">{{ $booking->customer?->full_name }}</div>
                        <div>{{ $booking->customer?->phone }}</div>
                        <div>{{ $booking->address?->line1 }} {{ $booking->address?->line2 }}</div>
                        <div>{{ $booking->address?->city?->name }} {{ $booking->address?->pincode }}</div>
                    </div>
                    <div class="space-y-1 sm:text-right">
                        <div class="font-bold uppercase tracking-wider text-gray-400">Service Professional</div>
                        <div class="font-bold text-gray-900 text-sm">{{ $booking->provider?->display_name ?? 'Hunar Partner' }}</div>
                        <div>Payment Method: {{ strtoupper($booking->payment?->method ?? 'N/A') }}</div>
                        <div>Payment Status: {{ ucfirst($booking->payment?->status ?? 'pending') }}</div>
                    </div>
                </div>

                <table class="w-full text-sm border-t border-b border-gray-200">
                    <thead>
                        <tr class="text-left text-xs uppercase tracking-wider text-gray-500 border-b border-gray-200">
                            <th class="py-3">Service</th>
                            <th class="py-3 text-right">Qty</th>
                            <th class="py-3 text-right">Unit Price</th>
                            <th class="py-3 text-right">Amount</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 tabular-nums">
                        @foreach ($booking->items as $item)
                            <tr>
                                <td class="py-3 font-medium text-gray-900">{{ $item->service?->name ?? 'Hunar Service' }}</td>
                                <td class="py-3 text-right text-gray-600">{{ rtrim(rtrim(number_format((float) $item->quantity, 2), '0'), '.') }}</td>
                                <td class="py-3 text-right text-gray-600">₹{{ number_format((float) $item->unit_price, 2) }}</td>
                                <td class="py-3 text-right font-semibold text-gray-900">₹{{ number_format((float) $item->line_total, 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                <div class="flex justify-end">
                    <div class="w-full sm:w-64 space-y-1.5 text-sm tabular-nums">
                        <div class="flex justify-between text-gray-600">
                            <span>Subtotal</span>
                            <span>₹{{ number_format((float) $booking->subtotal, 2) }}</span>
                        </div>
                        <div class="flex justify-between text-gray-600">
                            <span>GST (18%)</span>
                            <span>₹{{ number_format((float) $booking->tax, 2) }}</span>
                        </div>
                        @if ((float) $booking->discount > 0)
                            <div class="flex justify-between text-emerald-700">
                                <span>Referral Credits</span>
                                <span>-₹{{ number_format((float) $booking->discount, 2) }}</span>
                            </div>
                        @endif
                        <div class="border-t border-gray-200 pt-2 flex justify-between font-bold text-gray-900 text-base">
                            <span>Total Paid</span>
                            <span>₹{{ number_format((float) $booking->total, 2) }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
