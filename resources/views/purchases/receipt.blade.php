<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="text-xl font-semibold text-gray-900">Purchase Receipt {{ $purchase->invoice_no }}</h2>
            <button onclick="window.print()" class="rounded-md bg-gray-900 px-4 py-2 text-sm font-semibold text-white print:hidden">Print</button>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-sm rounded-lg border border-gray-200 bg-white p-5 text-sm shadow-sm print:border-0 print:shadow-none">
            <div class="text-center">
                <h3 class="font-bold text-gray-900">{{ auth()->user()->business?->name }}</h3>
                <p class="text-xs text-gray-500">{{ $purchase->purchase_date?->format('Y-m-d') }}</p>
                <p class="text-xs text-gray-500">{{ $purchase->supplier?->name ?? 'No supplier' }}</p>
                <p class="text-xs text-gray-500">{{ $purchase->warehouse?->name ?? '-' }}</p>
            </div>
            <div class="mt-4 divide-y divide-gray-100">
                @foreach ($purchase->items as $item)
                    <div class="py-2">
                        <div class="font-medium text-gray-900">{{ $item->product?->name }}</div>
                        <div class="flex justify-between text-xs text-gray-600">
                            <span>{{ number_format($item->quantity, 0) }} x {{ number_format($item->unit_cost, 2) }}</span>
                            <span>{{ number_format($item->line_total, 2) }}</span>
                        </div>
                    </div>
                @endforeach
            </div>
            <div class="mt-4 space-y-1 border-t border-gray-200 pt-3">
                <div class="flex justify-between"><span>Subtotal</span><span>{{ number_format($purchase->subtotal, 2) }}</span></div>
                <div class="flex justify-between"><span>Tax</span><span>{{ number_format($purchase->tax_total, 2) }}</span></div>
                <div class="flex justify-between"><span>Discount</span><span>{{ number_format($purchase->discount_total, 2) }}</span></div>
                <div class="flex justify-between text-base font-bold"><span>Total</span><span>{{ number_format($purchase->grand_total, 2) }}</span></div>
            </div>
        </div>
    </div>
</x-app-layout>
